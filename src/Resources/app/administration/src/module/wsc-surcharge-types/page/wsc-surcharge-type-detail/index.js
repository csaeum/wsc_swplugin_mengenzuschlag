/*
 * This file is part of wsc_swplugin_mengenzuschlag.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './wsc-surcharge-type-detail.html.twig';

const { Component } = Shopware;

Component.register('wsc-surcharge-type-detail', {
    template,

    inject: ['repositoryFactory'],

    data() {
        return {
            item: null,
            isLoading: false,
            isSaving: false,
            currentLanguageId: Shopware.Context.api.languageId,
            showMediaModal: false,
        };
    },

    computed: {
        repository() {
            return this.repositoryFactory.create('wsc_surcharge_type');
        },

        isCreateMode() {
            return !this.$route.params.id;
        },

        pageTitle() {
            return this.isCreateMode
                ? this.$tc('wsc-surcharge-types.detail.titleCreate')
                : this.$tc('wsc-surcharge-types.detail.titleEdit');
        },

        languageContext() {
            return { ...Shopware.Context.api, languageId: this.currentLanguageId };
        },

        mediaUploadTag() {
            return `wsc-surcharge-type-detail--${this.item?.id}`;
        },
    },

    created() {
        this.loadItem();
    },

    methods: {
        loadItem() {
            if (this.isCreateMode) {
                this.item = this.repository.create(this.languageContext);
                this.item.enabled = true;
                this.item.applyOncePerCart = false;
                this.item.smallQuantityAmount = 0;
                this.item.largeQuantityAmount = 0;
                return;
            }

            this.isLoading = true;
            this.repository.get(this.$route.params.id, this.languageContext).then((result) => {
                this.item = result;
                this.isLoading = false;
            });
        },

        onChangeLanguage(languageId) {
            this.currentLanguageId = languageId;
            this.loadItem();
        },

        onSave() {
            this.isSaving = true;
            this.repository.save(this.item, this.languageContext).then(() => {
                this.isSaving = false;
                Shopware.Store.get('notification').createNotification({
                    variant: 'success',
                    message: this.$tc('wsc-surcharge-types.detail.saveSuccess'),
                });
                this.$router.push({ name: 'wsc.surcharge.types.list' });
            }).catch(() => {
                this.isSaving = false;
                Shopware.Store.get('notification').createNotification({
                    variant: 'error',
                    message: this.$tc('wsc-surcharge-types.detail.saveError'),
                });
            });
        },

        onCancel() {
            this.$router.push({ name: 'wsc.surcharge.types.list' });
        },

        setMediaItem({ targetId }) {
            this.item.iconMediaId = targetId;
        },

        onDropMedia(dragData) {
            this.setMediaItem({ targetId: dragData.id });
        },

        onUnlinkIcon() {
            this.item.iconMediaId = null;
        },

        onMediaSelectionChange([mediaEntity]) {
            this.item.iconMediaId = mediaEntity.id;
        },
    },
});
