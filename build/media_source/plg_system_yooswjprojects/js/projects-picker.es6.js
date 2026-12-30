import { localizeEditor } from './editor-localization.js';

/**
 * SWJProjects item picker for the YOOtheme Pro customizer.
 *
 * Intercepts the `openItemPicker` event for the `swjprojects/projects` select-item
 * control and opens a modal with a searchable projects list, backed by the
 * `/swjprojects/projects` route. Resolving an item returns its id; the title is
 * resolved by the core `resolveItemTitle` handler through the same route.
 */
(() => {
    'use strict';

    const ROUTE = 'swjprojects/projects';
    let booted = false;

    const findApp = () => {
        const el = document.querySelector('.yo-customizer') || document.getElementById('customizer');
        return el && el.__vue__ ? el.__vue__ : null;
    };

    const boot = () => {
        const app = findApp();

        if (!app || !app.$events || booted) {
            return false;
        }

        booted = true;

        if (window.yootheme?.config?.locale === 'ru_RU') {
            localizeEditor();
        }

        app.$events.on('openItemPicker', function (event, field) {
            if (!field || field.route !== ROUTE) {
                return;
            }

            event.stopPropagation();

            return openPicker(event.origin || app);
        });

        return true;
    };

    const timer = setInterval(() => boot() && clearInterval(timer), 100);
    setTimeout(() => clearInterval(timer), 30000);

    function openPicker(origin) {
        const modal = origin.$modal({
            data: () => ({
                search: '',
                items: [],
                loading: false,
                offset: 0,
                limit: 20,
                exhausted: false,
                debounce: null,
                requestId: 0,
            }),

            methods: {
                async load() {
                    const requestId = ++this.requestId;
                    this.loading = true;

                    try {
                        const { body } = await this.$http.get(ROUTE, {
                            params: {
                                search: this.search || undefined,
                                limit: this.limit,
                                offset: this.offset,
                            },
                        });

                        if (requestId !== this.requestId) {
                            return;
                        }

                        this.items = this.offset ? this.items.concat(body.items) : body.items;
                        this.exhausted = body.items.length < this.limit;
                    } catch (error) {
                        if (requestId === this.requestId) {
                            this.exhausted = true;
                        }
                    } finally {
                        if (requestId === this.requestId) {
                            this.loading = false;
                        }
                    }
                },

                onSearch() {
                    // Invalidate the previous search immediately, including during the debounce.
                    this.requestId++;
                    this.offset = 0;
                    this.items = [];
                    this.loading = true;
                    clearTimeout(this.debounce);
                    this.debounce = setTimeout(() => this.load(), 300);
                },

                more() {
                    this.offset += this.limit;
                    this.load();
                },

                pick(item) {
                    // The id must be a string: the query argument is typed String, and an
                    // IntValue literal fails GraphQL coercion silently (empty element).
                    this.$emit('resolve', String(item.id));
                },
            },

            created() {
                this.load();
            },

            beforeDestroy() {
                this.requestId++;
                clearTimeout(this.debounce);
            },

            render(createElement) {
                // NOTE: this customizer's Vue drops a single VNode passed as children —
                // always pass children as an array.
                const rows = this.items.map((item) =>
                    createElement(
                        'li',
                        [
                            createElement(
                                'a',
                                {
                                    attrs: { href: '#' },
                                    on: {
                                        click: (event) => {
                                            event.preventDefault();
                                            this.pick(item);
                                        },
                                    },
                                },
                                [
                                    item.title,
                                    item.title !== item.element
                                        ? createElement(
                                              'span',
                                              { class: 'uk-text-muted uk-margin-small-left' },
                                              [item.element],
                                          )
                                        : null,
                                ],
                            ),
                        ],
                    ),
                );

                return createElement('div', [
                    createElement(
                        'div',
                        { class: 'uk-modal-header' },
                        [createElement('h2', { class: 'uk-modal-title' }, [this.$t('Select Project')])],
                    ),

                    createElement('div', { class: 'uk-modal-body' }, [
                        createElement('input', {
                            class: 'uk-input uk-margin-bottom',
                            attrs: {
                                type: 'text',
                                placeholder: this.$t('Search…'),
                                autofocus: true,
                            },
                            domProps: { value: this.search },
                            on: { input: (event) => { this.search = event.target.value; this.onSearch(); } },
                        }),

                        createElement(
                            'ul',
                            { class: 'uk-list uk-list-divider uk-overflow-auto', style: { maxHeight: '320px' } },
                            rows.length
                                ? rows
                                : [createElement(
                                      'li',
                                      { class: 'uk-text-muted uk-text-center' },
                                      [this.$t(this.loading ? 'Loading…' : 'No projects found.')],
                                  )],
                        ),

                        !this.exhausted && rows.length
                            ? [createElement(
                                  'button',
                                  {
                                      class: 'uk-button uk-button-default uk-width-1-1',
                                      attrs: { type: 'button', disabled: this.loading },
                                      on: { click: this.more },
                                  },
                                  [this.$t(this.loading ? 'Loading…' : 'Load more')],
                              )]
                            : null,
                    ]),

                    createElement(
                        'div',
                        { class: 'uk-modal-footer uk-text-right' },
                        [createElement(
                            'button',
                            {
                                class: 'uk-button uk-button-default uk-modal-close',
                                attrs: { type: 'button' },
                            },
                            [this.$t('Cancel')],
                        )],
                    ),
                ]);
            },
        });

        return modal.show({ container: true, width: '2-3' }).then((id) => id);
    }
})();
