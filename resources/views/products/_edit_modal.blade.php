<div id="editProductModal{{ $product->id }}" class="fixed inset-0 z-50"
     role="dialog" aria-modal="true" aria-labelledby="editProductTitle{{ $product->id }}">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm"
         onclick="closeEditProductModal({{ $product->id }})"></div>
    <div class="product-modal-frame">
        <div class="product-modal-panel">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
                <div>
                    <h2 id="editProductTitle{{ $product->id }}" class="text-lg font-semibold text-slate-800">Editar producto</h2>
                    <p class="mt-1 text-sm text-slate-500">Modifica la información del producto.</p>
                </div>
                <button type="button" aria-label="Cerrar" onclick="closeEditProductModal({{ $product->id }})"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <div class="product-modal-body">
                @include('products._form')
            </div>
        </div>
    </div>
</div>
