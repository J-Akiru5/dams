// Vuetify 3 Configuration - Government Design System
import 'vuetify/styles';
import '@mdi/font/css/materialdesignicons.css';
import { createVuetify } from 'vuetify';
import * as components from 'vuetify/components';
import * as directives from 'vuetify/directives';

// Government Design System Theme
// Philosophy: Utilitarian, High-Contrast, Print-Friendly
const governmentTheme = {
    dark: false, // No dark mode for government apps
    colors: {
        background: '#F3F4F6',      // Gray-100 - Application background
        surface: '#FFFFFF',          // White - Card/Panel backgrounds
        primary: '#1976D2',          // Blue-700 - Primary actions, navigation
        secondary: '#1565C0',        // Blue-800 - Sidebar background
        error: '#D32F2F',            // Red-700 - BLOCKED status, critical actions
        warning: '#FBC02D',          // Yellow-700 - Potential duplicates, warnings
        success: '#388E3C',          // Green-700 - ELIGIBLE status
        info: '#1976D2',             // Blue-700
        'on-background': '#212121', // Almost black - High readability text
        'on-surface': '#212121',
    },
};

export default createVuetify({
    components,
    directives,
    theme: {
        defaultTheme: 'governmentTheme',
        themes: {
            governmentTheme,
        },
    },
    defaults: {
        // Data Table defaults - compact, striped for government apps
        VDataTable: {
            density: 'compact',
            hover: true,
        },
        // Text fields - outlined variant standard
        VTextField: {
            variant: 'outlined',
            density: 'compact',
        },
        VSelect: {
            variant: 'outlined',
            density: 'compact',
        },
        VTextarea: {
            variant: 'outlined',
            density: 'compact',
        },
        // Chips for status display
        VChip: {
            size: 'small',
        },
        // Buttons
        VBtn: {
            variant: 'flat',
        },
    },
});
