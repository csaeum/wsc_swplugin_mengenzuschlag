/*
 * This file is part of wsc_swplugin_mengenzuschlag.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './wsc-surcharge-type-list.html.twig';
import './wsc-surcharge-type-list.scss';

const { Component } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('wsc-surcharge-type-list', {
    template,

    inject: ['repositoryFactory'],

    data() {
        return {
            items: null,
            isLoading: false,
            showDeleteModal: false,
            deleteId: null,
        };
    },

    computed: {
        repository() {
            return this.repositoryFactory.create('wsc_surcharge_type');
        },

        columns() {
            return [
                { property: 'name', label: this.$tc('wsc-surcharge-types.list.columnName'), primary: true },
                { property: 'tagName', label: this.$tc('wsc-surcharge-types.list.columnTagName') },
                { property: 'enabled', label: this.$tc('wsc-surcharge-types.list.columnEnabled') },
                { property: 'smallQuantityAmount', label: this.$tc('wsc-surcharge-types.list.columnSmallQuantityAmount') },
                { property: 'largeQuantityAmount', label: this.$tc('wsc-surcharge-types.list.columnLargeQuantityAmount') },
                { property: 'applyOncePerCart', label: this.$tc('wsc-surcharge-types.list.columnApplyOncePerCart') },
            ];
        },
    },

    created() {
        this.loadItems();
    },

    methods: {
        loadItems() {
            this.isLoading = true;
            this.repository.search(new Criteria(), Shopware.Context.api).then((result) => {
                this.items = result;
                this.isLoading = false;
            });
        },

        onCreateNew() {
            this.$router.push({ name: 'wsc.surcharge.types.create' });
        },

        onEdit(id) {
            this.$router.push({ name: 'wsc.surcharge.types.detail', params: { id } });
        },

        onDeleteConfirm(id) {
            this.deleteId = id;
            this.showDeleteModal = true;
        },

        onDeleteCancel() {
            this.showDeleteModal = false;
            this.deleteId = null;
        },

        onDeleteConfirmed() {
            const id = this.deleteId;
            this.showDeleteModal = false;
            this.deleteId = null;

            this.repository.delete(id, Shopware.Context.api).then(() => {
                Shopware.Store.get('notification').createNotification({
                    variant: 'success',
                    message: this.$tc('wsc-surcharge-types.list.deleteSuccess'),
                });
                this.loadItems();
            });
        },
    },
});
