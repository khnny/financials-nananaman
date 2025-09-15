// Global Utilities
// Currency configuration and helpers (default: Philippine Peso)
(function () {
    const defaultConfig = {
        locale: 'en-PH',
        currency: 'PHP',
        symbol: '₱',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    };

    const AppConfig = window.AppConfig || {};
    AppConfig.currency = AppConfig.currency || { ...defaultConfig };

    function setCurrency(options = {}) {
        AppConfig.currency = { ...AppConfig.currency, ...options };
    }

    function formatCurrency(value, options = {}) {
        const cfg = { ...AppConfig.currency, ...options };
        try {
            return new Intl.NumberFormat(cfg.locale, {
                style: 'currency',
                currency: cfg.currency,
                minimumFractionDigits: cfg.minimumFractionDigits,
                maximumFractionDigits: cfg.maximumFractionDigits
            }).format(Number(value || 0));
        } catch (e) {
            // Fallback
            const n = Number(value || 0).toFixed(cfg.minimumFractionDigits);
            return `${cfg.symbol}${Number(n).toLocaleString()}`;
        }
    }

    // Expose globally
    window.AppConfig = AppConfig;
    window.setCurrency = setCurrency;
    window.formatCurrency = formatCurrency;
})();

