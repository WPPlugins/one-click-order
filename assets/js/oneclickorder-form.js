/**
 * One Click Order – Form Interactions
 * Handles:
 * - Receipt upload label update
 * - Buy Now for simple, variable, grouped (variation/qty/attributes pass)
 * - Quantity increase/decrease buttons
 * @since 1.2
 */
document.addEventListener('DOMContentLoaded', function () {

    // ========== BUY NOW BUTTON LOGIC ==========
    document.body.addEventListener('click', function (e) {
        var btn = e.target.closest('.oneclickorder-buy-now-button');
        if (!btn) return;

        var productType = btn.getAttribute('data-product_type');
        var url = btn.getAttribute('href');
        var params = {};

        // --- Variable Product ---
        if (productType === 'variable') {
            var $form = document.querySelector('form.variations_form');
            if ($form) {
                // All variation attributes
                $form.querySelectorAll('[name^=attribute_]').forEach(function (field) {
                    if (field.value) params[field.name] = field.value;
                });
                // Qty
                var qtyInput = $form.querySelector('input.qty');
                params['oneclickorder_qty'] = qtyInput && qtyInput.value ? qtyInput.value : 1;
                // Variation ID
                var variationIdInput = $form.querySelector('input[name=variation_id]');
                if (variationIdInput && variationIdInput.value) params['oneclickorder_variation_id'] = variationIdInput.value;
            }
        }
        // --- Grouped Product ---
        else if (productType === 'grouped') {
            var grouped = {};
            document.querySelectorAll('.products .quantity input.qty, .group_table .quantity input.qty').forEach(function (input) {
                var childId = input.getAttribute('name').replace(/.*\[(\d+)\]/, '$1');
                var qty = parseInt(input.value, 10) || 0;
                if (qty > 0) grouped[childId] = qty;
            });
            params['oneclickorder_grouped'] = JSON.stringify(grouped);
        }
        // --- Simple or Other Products ---
        else {
            var qtyInput = document.querySelector('input.qty');
            params['oneclickorder_qty'] = qtyInput && qtyInput.value ? qtyInput.value : 1;
        }

        // --- Build Updated URL ---
        var u = new URL(url, window.location.origin);
        for (var k in params) u.searchParams.set(k, params[k]);
        // Always set href so middle click/open-in-new-tab works!
        btn.setAttribute('href', u.toString());

        // Only redirect if normal left click (not ctrl/cmd/new tab)
        if (!e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey && e.button === 0) {
            window.location.href = u.toString();
            e.preventDefault();
            return false;
        }
    });


    // ========== Settings page (show/hide based on radio group) ==========
    var conflictGroups = ['name', 'address'];
    conflictGroups.forEach(function (groupKey) {
        var radios = document.querySelectorAll('input[name="oneclickorder_settings[' + groupKey + '_format]"]');
        function toggle() {
            ['full', 'split'].forEach(function (optionKey) {
                var rows = document.querySelectorAll('.' + groupKey + '-row-' + optionKey);
                rows.forEach(function (row) {
                    var checkedRadio = document.querySelector('input[name="oneclickorder_settings[' + groupKey + '_format]"]:checked');
                    row.style.display = (checkedRadio && checkedRadio.value === optionKey) ? 'flex' : 'none';
                });
            });
        }
        radios.forEach(function (radio) {
            radio.addEventListener('change', toggle);
        });
        toggle();
    });

    // ========== MODAL LOGIC ==========
    var modal = document.getElementById('oneclickorder-upgrade-modal');
    if (modal) {
        document.querySelectorAll('button.oneclickorder-upgrade-modal-trigger').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                modal.style.display = 'flex';
            });
        });

        var closeBtn = modal.querySelector('.oneclickorder-modal-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                modal.style.display = 'none';
            });
        }

        window.addEventListener('click', function (event) {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });

        modal.style.display = 'none';
    }

    // ========== WooCommerce Single Product (native cart) Qty Sync ==========
    var buyNowBtn = document.getElementById('oneclickorder-buy-now-btn');
    if (buyNowBtn) {
        buyNowBtn.addEventListener('click', function (e) {
            // Find WooCommerce native qty
            var qtyInput = document.querySelector('form.cart input.qty');
            if (qtyInput) {
                var qty = parseInt(qtyInput.value, 10) || 1;
                var url = new URL(buyNowBtn.getAttribute('href'), window.location.origin);
                url.searchParams.set('oneclickorder_qty', qty);
                buyNowBtn.setAttribute('href', url.toString());
            }
        });
    }
});
