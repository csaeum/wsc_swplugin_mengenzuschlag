import './page/wsc-surcharge-type-list';
import './page/wsc-surcharge-type-detail';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';
import frFR from './snippet/fr-FR.json';

const { Module } = Shopware;

Module.register('wsc-surcharge-types', {
    type: 'plugin',
    name: 'wsc-surcharge-types',
    title: 'wsc-surcharge-types.title',
    description: 'wsc-surcharge-types.title',
    color: '#ff6900',
    icon: 'regular-shopping-bag',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
        'fr-FR': frFR,
    },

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
