jQuery(document).ready(function ($) {
    const container = $('.wcco-frontend-options');
    if (!container.length) return;

    const basePrice = parseFloat(container.data('base-price')) || 0;
    const priceDisplay = $('.wcco-total-price-display');
    const priceWrapper = $('.wcco-total-price-wrapper');

    function formatPrice(price) {
        let n = price.toFixed(wcco_params.num_decimals);
        n = n.replace('.', wcco_params.decimal_sep);
        n = n.replace(/\B(?=(\d{3})+(?!\d))/g, wcco_params.thousand_sep);

        switch (wcco_params.currency_pos) {
            case 'left': return wcco_params.currency_symbol + n;
            case 'left_space': return wcco_params.currency_symbol + ' ' + n;
            case 'right': return n + wcco_params.currency_symbol;
            case 'right_space': return n + ' ' + wcco_params.currency_symbol;
            default: return wcco_params.currency_symbol + n;
        }
    }

    function calculateTotal() {
        let totalExtra = 0;
        let hasSelection = false;

        container.find('select.wcco-select').each(function () {
            const opt = $(this).find('option:selected');
            if (opt.val() && opt.data('price')) {
                totalExtra += parseFloat(opt.data('price')) || 0;
                hasSelection = true;
            } else if (opt.val()) {
                hasSelection = true;
            }
        });

        container.find('input[type="radio"]:checked').each(function () {
            if ($(this).data('price')) {
                totalExtra += parseFloat($(this).data('price')) || 0;
            }
            hasSelection = true;
        });

        if (hasSelection && totalExtra > 0) {
            const finalPrice = basePrice + totalExtra;
            priceDisplay.html(formatPrice(finalPrice));
            priceWrapper.slideDown();
        } else {
            priceWrapper.slideUp();
        }
    }

    container.on('change', 'select, input[type="radio"]', function () {
        calculateTotal();
    });

    container.on('change', '.wcco-swatch-radio', function () {
        const val = $(this).val();
        $(this).closest('.wcco-field-group').find('.wcco-swatch-selected-name').text(val);
    });

    calculateTotal();
});
