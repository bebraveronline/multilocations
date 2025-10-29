(function() {
    'use strict';

    const { PluginSidebar, PluginSidebarMoreMenuItem } = wp.editPost;
    const { PanelBody, CheckboxControl, Button } = wp.components;
    const { useSelect, useDispatch } = wp.data;
    const { useState, useEffect } = wp.element;
    const { __ } = wp.i18n;
    const { registerPlugin } = wp.plugins;

    function MultiLocationsPanel() {
        const [towns, setTowns] = useState([]);
        const [selectedTowns, setSelectedTowns] = useState([]);
        const [loading, setLoading] = useState(true);
        const [selectAll, setSelectAll] = useState(false);

        const postId = useSelect(select => select('core/editor').getCurrentPostId());
        const { editPost } = useDispatch('core/editor');

        // Fetch towns and selected towns on component mount
        useEffect(() => {
            fetchTownsData();
        }, [postId]);

        // Update selectAll state when selectedTowns changes
        useEffect(() => {
            if (towns.length > 0) {
                setSelectAll(selectedTowns.length === towns.length);
            }
        }, [selectedTowns, towns]);

        const fetchTownsData = async () => {
            setLoading(true);
            try {
                // Fetch available towns
                const townsResponse = await wp.apiFetch({
                    path: '/wp/v2/multi-locations/towns'
                });

                // Fetch selected towns for this post
                const selectedResponse = await wp.apiFetch({
                    path: `/wp/v2/multi-locations/selected-towns/${postId}`
                });

                setTowns(townsResponse || []);
                setSelectedTowns(selectedResponse || []);
            } catch (error) {
                console.error('Error fetching towns data:', error);
                // Fallback: try to get data from meta
                const postMeta = wp.data.select('core/editor').getEditedPostAttribute('meta');
                if (postMeta && postMeta._ml_selected_towns) {
                    setSelectedTowns(postMeta._ml_selected_towns);
                }
            }
            setLoading(false);
        };

        const handleTownToggle = (townId) => {
            const newSelectedTowns = selectedTowns.includes(townId)
                ? selectedTowns.filter(id => id !== townId)
                : [...selectedTowns, townId];

            setSelectedTowns(newSelectedTowns);
            
            // Update post meta
            editPost({
                meta: {
                    _ml_selected_towns: newSelectedTowns
                }
            });
        };

        const handleSelectAll = () => {
            const newSelectAll = !selectAll;
            const newSelectedTowns = newSelectAll ? towns.map(town => town.id) : [];
            
            setSelectAll(newSelectAll);
            setSelectedTowns(newSelectedTowns);
            
            // Update post meta
            editPost({
                meta: {
                    _ml_selected_towns: newSelectedTowns
                }
            });
        };

        // Group towns by county
        const townsByCounty = towns.reduce((acc, town) => {
            const county = town.county_name || 'Uncategorized';
            if (!acc[county]) {
                acc[county] = [];
            }
            acc[county].push(town);
            return acc;
        }, {});

        if (loading) {
            return wp.element.createElement('div', { className: 'ml-loading' }, 
                __('Loading towns...', 'multi-locations')
            );
        }

        return wp.element.createElement('div', { className: 'multi-locations-panel' },
            wp.element.createElement(PanelBody, {
                title: __('Available Towns', 'multi-locations'),
                initialOpen: true
            },
                wp.element.createElement('div', { className: 'select-all-control' },
                    wp.element.createElement(CheckboxControl, {
                        label: __('Select all towns', 'multi-locations'),
                        checked: selectAll,
                        onChange: handleSelectAll
                    })
                ),
                
                wp.element.createElement('div', { className: 'town-selection-area' },
                    towns.length === 0 
                        ? wp.element.createElement('div', { className: 'empty-state' },
                            __('No towns available. Please add towns first in Location Settings.', 'multi-locations')
                        )
                        : Object.entries(townsByCounty).map(([county, countyTowns]) =>
                            wp.element.createElement('div', { key: county, className: 'county-group' },
                                wp.element.createElement('h4', null, county),
                                countyTowns.map(town =>
                                    wp.element.createElement(CheckboxControl, {
                                        key: town.id,
                                        label: town.town_name,
                                        checked: selectedTowns.includes(town.id),
                                        onChange: () => handleTownToggle(town.id)
                                    })
                                )
                            )
                        )
                ),
                
                wp.element.createElement('div', { className: 'selection-summary' },
                    selectedTowns.length > 0 
                        ? `${selectedTowns.length} town${selectedTowns.length > 1 ? 's' : ''} selected`
                        : __('No towns selected', 'multi-locations')
                )
            )
        );
    }

    function MultiLocationsPlugin() {
        return wp.element.createElement(wp.element.Fragment, null,
            wp.element.createElement(PluginSidebarMoreMenuItem, {
                target: 'multi-locations-sidebar',
                icon: 'location-alt'
            }, __('Multi Locations', 'multi-locations')),
            
            wp.element.createElement(PluginSidebar, {
                name: 'multi-locations-sidebar',
                title: __('Multi Locations', 'multi-locations'),
                icon: 'location-alt'
            }, wp.element.createElement(MultiLocationsPanel))
        );
    }

    // Register the plugin
    registerPlugin('multi-locations', {
        render: MultiLocationsPlugin,
        icon: 'location-alt'
    });

})();