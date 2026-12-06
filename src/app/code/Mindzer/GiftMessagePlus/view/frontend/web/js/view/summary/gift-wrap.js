define([
    'Magento_Checkout/js/view/summary/abstract-total',
    'Magento_Checkout/js/model/totals'
], function (Component, totals) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Mindzer_GiftMessagePlus/summary/gift-wrap'
        },

        isDisplayed: function () {
            var segment = totals.getSegment('mindzer_giftwrap');

            return segment && Number(segment.value) > 0;
        },

        getValue: function () {
            var segment = totals.getSegment('mindzer_giftwrap');

            return this.getFormattedPrice(
                segment ? Number(segment.value) : 0
            );
        }
    });
});