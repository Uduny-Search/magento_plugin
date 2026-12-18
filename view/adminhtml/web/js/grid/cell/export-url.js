/**
 * External URL column renderer with a "Copy" button.
 *
 * Renders the public export feed URL for each export list and lets the admin
 * copy it to the clipboard with a single click.
 */
define([
    'Magento_Ui/js/grid/columns/column',
    'ko'
], function (Column, ko) {
    'use strict';

    return Column.extend({
        defaults: {
            bodyTmpl: 'UnusualDope_Uduny/grid/cell/export-url',
            copied: ko.observable(null)
        },

        /**
         * @param {Object} row
         * @return {String}
         */
        getUrl: function (row) {
            return row.export_url || '';
        },

        /**
         * Copy the given URL to the clipboard.
         *
         * @param {String} url
         * @param {Object} row
         */
        copy: function (url, row) {
            var self = this;

            if (!url) {
                return;
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    self.flash(row);
                }).catch(function () {
                    self.fallbackCopy(url);
                    self.flash(row);
                });
                return;
            }

            self.fallbackCopy(url);
            self.flash(row);
        },

        /**
         * Legacy clipboard fallback.
         *
         * @param {String} url
         */
        fallbackCopy: function (url) {
            var textarea = document.createElement('textarea');

            textarea.value = url;
            textarea.setAttribute('readonly', 'readonly');
            textarea.style.position = 'absolute';
            textarea.style.left = '-9999px';
            document.body.appendChild(textarea);
            textarea.select();

            try {
                document.execCommand('copy');
            } catch (e) {
                // Ignore: nothing more we can do without clipboard access.
            }

            document.body.removeChild(textarea);
        },

        /**
         * Briefly flag a row as copied.
         *
         * @param {Object} row
         */
        flash: function (row) {
            var id = row.entity_id;

            this.copied(id);
            setTimeout(function () {
                this.copied(null);
            }.bind(this), 1500);
        },

        /**
         * @param {Object} row
         * @return {Boolean}
         */
        isCopied: function (row) {
            return this.copied() === row.entity_id;
        }
    });
});
