/*
 * This file is part of wsc_swplugin_mengenzuschlag.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import './page/wsc-surcharge-type-list';
import './page/wsc-surcharge-type-detail';

const { Module } = Shopware;

Module.register('wsc-surcharge-types', {
    type: 'plugin',
    name: 'wsc-surcharge-types',
    title: 'wsc-surcharge-types.title',
    description: 'wsc-surcharge-types.title',
    color: '#ff6900',
    icon: 'regular-shopping-bag',


    routes: {
        list: {
            component: 'wsc-surcharge-type-list',
            path: 'list',
        },
        create: {
            component: 'wsc-surcharge-type-detail',
            path: 'create',
        },
        detail: {
            component: 'wsc-surcharge-type-detail',
            path: 'detail/:id',
            props: {
                default(route) {
                    return { id: route.params.id };
                },
            },
        },
    },

    settingsItem: {
        group: 'plugins',
        to: 'wsc.surcharge.types.list',
        icon: 'regular-shopping-bag',
    },
});
