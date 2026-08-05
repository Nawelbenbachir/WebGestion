<form id="facture-create-form" action="{{ route('documents.store') }}" method="POST" class="text-sm">
    @csrf

    <input type="hidden" name="societe_id" value="{{ $parametre->derniere_societe ?? '' }}">
    <input type="hidden" name="type_document" id="type_document" value="{{ $type ?? 'facture' }}">
    <input type="hidden" name="code_document" value="{{ $prochainNumero ?? '' }}">
    <input type="hidden" id="total_ht" name="total_ht" value="0">
    <input type="hidden" id="total_tva" name="total_tva" value="0">
    <input type="hidden" id="total_ttc" name="total_ttc" value="0">

    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 bg-gray-50 dark:bg-gray-900 p-3 rounded-t-lg border-b dark:border-gray-700">

        <div class="md:col-span-5 space-y-2 border-r dark:border-gray-700 pr-4">
            <h3 class="font-bold text-blue-600 dark:text-blue-400 uppercase text-xs">Informations Client</h3>

            <div>
                <x-input-label for="client_id" value="Client" />
                <select name="client_id" id="client_id" required
                        class="w-full rounded border-gray-300 dark:bg-gray-800 dark:text-white px-2 py-1"
                        onchange="updateClientInfos(this)">
                    <option value="">-- Choisir un client --</option>
                    @foreach ($clients as $client)
                        @php
                            $isSelected = (old('client_id', $selectedClientId ?? '') == $client->id);
                        @endphp
                        <option value="{{ $client->id }}"
                                @if($isSelected) selected @endif
                                data-adresse1="{{ $client->adresse1 }}"
                                data-adresse2="{{ $client->adresse2 }}"
                                data-cp="{{ $client->code_postal }}"
                                data-ville="{{ $client->ville }}"
                                data-tel="{{ $client->telephone }}"
                                data-email="{{ $client->email }}">
                            {{ $client->code_cli }} - {{ $client->societe }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium dark:text-gray-300">Adresse</label>
                <input type="text" name="adresse1" id="adresse1" value="{{ old('adresse1') }}" placeholder="Rue..."
                       class="w-full rounded border-gray-300 dark:bg-gray-800 dark:text-white px-2 py-1 mb-1" readonly>
                <input type="text" name="adresse2" id="adresse2" value="{{ old('adresse2') }}" placeholder="Appt, étage..."
                       class="w-full rounded border-gray-300 dark:bg-gray-800 dark:text-white px-2 py-1" readonly>
            </div>

            <div class="grid grid-cols-3 gap-1">
                <div class="col-span-1">
                    <label class="block text-xs font-medium">CP</label>
                    <input type="text" name="code_postal" id="code_postal" value="{{ old('code_postal') }}"
                           class="w-full rounded border-gray-300 dark:bg-gray-800 dark:text-white px-2 py-1" readonly>
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-medium">Ville</label>
                    <input type="text" name="ville" id="ville" value="{{ old('ville') }}"
                           class="w-full rounded border-gray-300 dark:bg-gray-800 dark:text-white px-2 py-1" readonly>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium">Téléphone</label>
                    <input type="text" name="telephone" id="telephone" value="{{ old('telephone') }}"
                           class="w-full rounded border-gray-300 dark:bg-gray-800 px-2 py-1" readonly>
                </div>
                <div>
                    <label class="block text-xs font-medium">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}"
                           class="w-full rounded border-gray-300 dark:bg-gray-800 px-2 py-1" readonly>
                </div>
            </div>
        </div>

        <div class="md:col-span-7 space-y-2">
            <h3 class="font-bold text-emerald-600 dark:text-emerald-400 uppercase text-xs">Détails du Document</h3>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium">N° de Document</label>
                    <input type="text" value="{{ $prochainNumero }}" readonly
                           class="w-full rounded border-gray-200 bg-gray-100 dark:bg-gray-700 px-2 py-1 font-mono text-gray-500">
                </div>
                <div>
                    <label class="block text-xs font-medium">Statut</label>
                    <select name="statut" class="w-full rounded border-gray-300 dark:bg-gray-800 px-2 py-1 text-sm">
                        <option value="brouillon">Brouillon</option>
                        <option value="envoye">Envoyé</option>
                        <option value="paye">Payé</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium">Date Document</label>
                    <input type="date" name="date_document" value="{{ old('date_document', date('Y-m-d')) }}"
                           class="w-full rounded border-gray-300 dark:bg-gray-800 px-2 py-1">
                </div>
                <div>
                    <label class="block text-xs font-medium">Échéance / Validité</label>
                    <input type="date" name="date_echeance" value="{{ old('date_echeance', date('Y-m-d', strtotime('+30 days'))) }}"
                           class="w-full rounded border-gray-300 dark:bg-gray-800 px-2 py-1">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium">Commentaire interne / Note</label>
                <textarea name="commentaire" rows="2" placeholder="Note pour ce document..."
                          class="w-full rounded border-gray-300 dark:bg-gray-800 px-2 py-1">{{ old('commentaire') }}</textarea>
            </div>
        </div>
    </div>

    {{-- Lignes du document --}}
    <div class="bg-white dark:bg-gray-900 shadow-md rounded-lg mt-4">
        <div class="p-4 overflow-x-auto">
            @php
                $produitsJson = $produits->map(fn($p) => [
                    'id' => $p->id,
                    'code' => $p->code_produit,
                    'description' => $p->description,
                    'prix' => $p->prix_ht,
                    'tva' => $p->tva,
                ])->values();
            @endphp
            <table class="w-full text-sm table-fixed" id="lignesTable" data-produits='@json($produitsJson)'>
                <colgroup>
                    <col class="w-28"><col><col class="w-24"><col class="w-28"><col class="w-20"><col class="w-28"><col class="w-16">
                </colgroup>
                <thead>
                    <tr class="text-xs uppercase text-gray-500 dark:text-gray-400">
                        <th class="px-3 py-2 text-left font-medium">Produit</th>
                        <th class="px-3 py-2 text-left font-medium">Description</th>
                        <th class="px-3 py-2 text-right font-medium">Quantité</th>
                        <th class="px-3 py-2 text-right font-medium">Prix HT (€)</th>
                        <th class="px-3 py-2 text-right font-medium">TVA (%)</th>
                        <th class="px-3 py-2 text-right font-medium">Total TTC (€)</th>
                        <th class="px-3 py-2 w-16"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr>
                        <td class="px-3 py-2">
                            <input type="text" name="lignes[0][produit_code]" placeholder="Nom ou référence produit..." autocomplete="off"
                                class="produit-input w-full bg-transparent border-0 focus:ring-1 focus:ring-blue-500 rounded px-1 py-1 text-gray-900 dark:text-white truncate"
                                value="{{ old('lignes.0.produit_code') }}">
                        </td>
                        <td class="px-3 py-2">
                            <input type="text" name="lignes[0][description]" readonly
                                class="w-full bg-transparent border-0 px-1 py-1 text-gray-500 dark:text-gray-400 description truncate">
                        </td>
                        <td class="px-3 py-2">
                            <input type="number" name="lignes[0][quantite]" value="1" min="1"
                                class="text-right w-full bg-transparent border-0 focus:ring-1 focus:ring-blue-500 rounded px-1 py-1 quantite">
                        </td>
                        <td class="px-3 py-2">
                            <input type="number" name="lignes[0][prix_unitaire_ht]" step="0.01" readonly
                                class="w-full bg-transparent border-0 px-1 py-1 text-right text-gray-500 dark:text-gray-400 prix">
                        </td>
                        <td class="px-3 py-2">
                            <select name="lignes[0][taux_tva]"
                                    class="w-full bg-transparent border-0 focus:ring-1 focus:ring-blue-500 rounded px-1 py-1 text-right text-gray-900 dark:text-white tva">
                                <option value="20">20 %</option>
                                <option value="10">10 %</option>
                                <option value="5.5">5,5 %</option>
                                <option value="2.1">2,1 %</option>
                                <option value="0">0 % (exonéré)</option>
                            </select>
                        </td>
                        <td class="px-3 py-2">
                            <input type="number" name="lignes[0][total_ttc]" step="0.01" readonly
                                class="w-full bg-transparent border-0 px-1 py-1 font-medium text-right text-gray-900 dark:text-white total">
                        </td>
                        <td class="text-center flex justify-center gap-1">
                            <button type="button" class="addRowBelow p-1.5 text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 rounded-md transition-all group" title="Ajouter en dessous">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
                            </button>
                            <button type="button" class="removeRow p-1.5 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-md transition-all group" title="Supprimer la ligne">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </button>
                        </td>
                    </tr>
                </tbody>
                <tfoot class="border-t border-gray-200 dark:border-gray-700 font-bold">
                    <tr>
                        <td colspan="3" class="text-right px-4 py-2 uppercase text-xs text-gray-500">Totaux</td>
                        <td class="px-3 py-2 text-right"><span id="display_total_ht">0.00</span> €</td>
                        <td class="px-3 py-2 text-right"><span id="display_total_tva">0.00</span> €</td>
                        <td class="px-3 py-2 text-right bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400">
                            <span id="display_total_ttc">0.00</span> €
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="flex justify-end items-center gap-3 p-4 border-t bg-gray-50 dark:bg-gray-900 rounded-b-lg mt-2">
        <x-primary-button class="px-6 py-2">Créer le document</x-primary-button>
        <button type="button" onclick="closeModal()" class="px-4 py-2 bg-white dark:bg-gray-700 border border-gray-300 rounded shadow-sm text-sm font-medium">
            Annuler
        </button>
    </div>
</form>