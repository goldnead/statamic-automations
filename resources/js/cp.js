/**
 * Statamic Automations — CP entry point
 *
 * Statamic 6 uses Inertia.js to dispatch CP pages to Vue components.
 * This file does NOT mount its own Vue app — it registers our pages
 * with Statamic's Inertia plugin, which then renders them inside the
 * native CP layout.
 *
 * See https://statamic.dev/extending/control-panel#inertia-pages
 */

import '../css/cp.css';
import './support/csrf';

import Dashboard from './pages/Dashboard.vue';
import AutomationsIndex from './pages/Automations/Index.vue';
import AutomationsEdit from './pages/Automations/Edit.vue';
import RunsIndex from './pages/Runs/Index.vue';
import RunsShow from './pages/Runs/Show.vue';
import TemplatesIndex from './pages/Templates/Index.vue';
import ImportPage from './pages/Import.vue';
import AuditIndex from './pages/Audit/Index.vue';
import RulesIndex from './pages/Rules/Index.vue';
import SetupRequired from './pages/SetupRequired.vue';
import ConnectionsIndex from './pages/Connections/Index.vue';
import ConnectionsEdit from './pages/Connections/Edit.vue';

Statamic.booting(() => {
    Statamic.$inertia.register('statamic-automations::Dashboard', Dashboard);
    Statamic.$inertia.register('statamic-automations::Automations/Index', AutomationsIndex);
    Statamic.$inertia.register('statamic-automations::Automations/Edit', AutomationsEdit);
    Statamic.$inertia.register('statamic-automations::Runs/Index', RunsIndex);
    Statamic.$inertia.register('statamic-automations::Runs/Show', RunsShow);
    Statamic.$inertia.register('statamic-automations::Templates/Index', TemplatesIndex);
    Statamic.$inertia.register('statamic-automations::Import', ImportPage);
    // No `Settings/Show`: the settings screen is brand-context's now
    // (`brand-context::Settings`), one page for the whole suite.
    Statamic.$inertia.register('statamic-automations::Audit/Index', AuditIndex);
    Statamic.$inertia.register('statamic-automations::Rules/Index', RulesIndex);
    Statamic.$inertia.register('statamic-automations::Connections/Index', ConnectionsIndex);
    Statamic.$inertia.register('statamic-automations::Connections/Edit', ConnectionsEdit);
    // The one screen every listing above falls back to when its tables are not
    // migrated yet. The name must read exactly as `Setup::guard()` writes it.
    Statamic.$inertia.register('statamic-automations::SetupRequired', SetupRequired);
});
