/**
 * Subscriber Card Customization JavaScript
 * Manages theme preview, preset selection, and API calls
 */

// Preset themes
const THEME_PRESETS = [
    {
        id: 'aurora',
        name: 'Aurora',
        bgColor: '#667eea',
        txtColor: '#ffffff',
        pattern: 'waves',
        opacity: 15
    },
    {
        id: 'sunset',
        name: 'Sunset',
        bgColor: '#f093fb',
        txtColor: '#ffffff',
        pattern: 'geometric',
        opacity: 18
    },
    {
        id: 'teal-grid',
        name: 'Teal Grid',
        bgColor: '#06b6d4',
        txtColor: '#ffffff',
        pattern: 'dots',
        opacity: 14
    },
    {
        id: 'midnight',
        name: 'Midnight',
        bgColor: '#1e293b',
        txtColor: '#ffffff',
        pattern: 'stripes',
        opacity: 12
    },
    {
        id: 'mint',
        name: 'Mint',
        bgColor: '#10b981',
        txtColor: '#ffffff',
        pattern: 'diagonal',
        opacity: 16
    },
    {
        id: 'coral',
        name: 'Coral',
        bgColor: '#f97316',
        txtColor: '#ffffff',
        pattern: 'none',
        opacity: 0
    }
];

// Current editing state
let currentSubscriber = null;
let currentTheme = null;

// DOM Elements
let modal = null;
let cardPreviewEl = null;
let cardPatternEl = null;
let themeBgInput = null;
let themeTxtInput = null;
let themePatternSelect = null;
let themeOpacitySlider = null;

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    // Cache DOM elements
    modal = document.getElementById('themeModal');
    cardPreviewEl = document.getElementById('cardPreview');
    cardPatternEl = document.getElementById('cardPattern');
    themeBgInput = document.getElementById('themeBg');
    themeTxtInput = document.getElementById('themeTxt');
    themePatternSelect = document.getElementById('themePattern');
    themeOpacitySlider = document.getElementById('themeOpacity');

    // Event listeners
    if (themeBgInput) themeBgInput.addEventListener('change', updateCardPreview);
    if (themeTxtInput) themeTxtInput.addEventListener('change', updateCardPreview);
    if (themePatternSelect) themePatternSelect.addEventListener('change', updateCardPreview);
    if (themeOpacitySlider) themeOpacitySlider.addEventListener('input', updateCardPreview);

    // Load subscribers
    loadSubscribers();

    // Close modal button
    const closeBtn = document.getElementById('themeModalClose');
    if (closeBtn) closeBtn.addEventListener('click', closeModal);

    // Save button
    const saveBtn = document.getElementById('themeModalSave');
    if (saveBtn) saveBtn.addEventListener('click', saveTheme);

    // Cancel button
    const cancelBtn = document.getElementById('themeModalCancel');
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
});

/**
 * Load all subscribers and display their card themes
 */
async function loadSubscribers() {
    try {
        const response = await fetch('../admin_API/get_all_subscriber_card_themes.php');
        const data = await response.json();

        if (!data.success) {
            showError('Failed to load subscribers');
            return;
        }

        renderSubscriberCards(data.subscribers);
    } catch (error) {
        console.error('Error loading subscribers:', error);
        showError('Error loading subscribers: ' + error.message);
    }
}

/**
 * Render subscriber cards in the grid
 */
function renderSubscriberCards(subscribers) {
    const container = document.getElementById('subscriberCardsGrid');
    if (!container) return;

    if (subscribers.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">
                    <ion-icon name="people-outline"></ion-icon>
                </div>
                <p class="empty-state-text">No subscribers found</p>
            </div>
        `;
        return;
    }

    container.innerHTML = subscribers.map(sub => `
        <div class="subscriber-card-item">
            <div class="subscriber-card-header">
                <div class="subscriber-card-header-top">
                    <div class="subscriber-info">
                        <div class="subscriber-name">${sub.full_name}</div>
                        <div class="subscriber-id">ID: ${sub.account_id}</div>
                        <div class="subscriber-email">${sub.email_address}</div>
                    </div>
                    <span class="subscriber-status-badge ${sub.subscription_status.toLowerCase()}">${sub.subscription_status}</span>
                </div>
            </div>
            
            <div class="subscriber-card-preview-wrapper">
                ${renderCardPreview(sub)}
            </div>
            
            <div class="subscriber-card-actions">
                <button class="btn-customize" onclick="openModal('${sub.account_id}')">
                    <ion-icon name="brush-outline"></ion-icon>
                    Customize Card
                </button>
                <button class="btn-reset" onclick="resetToDefault('${sub.account_id}')">
                    <ion-icon name="refresh-outline"></ion-icon>
                </button>
            </div>
        </div>
    `).join('');
}

/**
 * Render individual card preview HTML
 */
function renderCardPreview(subscriber) {
    const theme = subscriber.card_theme;
    const patternClass = `pattern-${theme.pattern}`;
    const patternOpacity = theme.pattern === 'none' ? 0 : (theme.opacity / 100);
    
    // Generate card ID (example format)
    const cardId = 'PR-' + String(subscriber.account_id).padStart(7, '0');
    
    // Calculate expiry date (example: 3 years from now)
    const expiry = new Date();
    expiry.setFullYear(expiry.getFullYear() + 3);
    const expiryStr = (expiry.getMonth() + 1).toString().padStart(2, '0') + '/' + expiry.getFullYear().toString().slice(-2);

    return `
        <div class="subscriber-card-preview" style="background-color: ${theme.bgColor}; color: ${theme.txtColor};">
            <div class="subscriber-card-pattern ${patternClass}" style="opacity: ${patternOpacity};"></div>
            
            <div class="subscriber-card-content">
                <div class="subscriber-card-header-top-preview">
                    <div class="subscriber-card-logo">Pridens.</div>
                    <div class="subscriber-card-badge">ACTIVE</div>
                </div>
                <div class="subscriber-card-points">
                    <div class="subscriber-card-points-label">Total Points</div>
                    <div class="subscriber-card-points-value">0</div>
                </div>
            </div>
            
            <div class="subscriber-card-content">
                <div class="subscriber-card-footer-preview">
                    <div>
                        <div class="subscriber-card-id">${cardId}</div>
                        <div style="font-size: 9px; margin-top: 2px; opacity: 0.85;">${subscriber.full_name}</div>
                    </div>
                    <div class="subscriber-card-expiry">EXP ${expiryStr}</div>
                </div>
            </div>
        </div>
    `;
}

/**
 * Open customization modal for a subscriber
 */
async function openModal(accountId) {
    try {
        // Fetch current theme
        const response = await fetch(`../admin_API/get_subscriber_card_theme.php?account_id=${accountId}`);
        const data = await response.json();

        if (!data.success) {
            showError('Failed to load card theme');
            return;
        }

        currentSubscriber = { account_id: accountId };
        currentTheme = data.theme;

        // Populate form
        themeBgInput.value = currentTheme.bgColor;
        themeTxtInput.value = currentTheme.txtColor;
        themePatternSelect.value = currentTheme.pattern;
        themeOpacitySlider.value = currentTheme.opacity;

        // Update hex displays
        document.getElementById('themeBgHex').value = currentTheme.bgColor.toUpperCase();
        document.getElementById('themeTxtHex').value = currentTheme.txtColor.toUpperCase();
        document.getElementById('opacityValue').textContent = currentTheme.opacity + '%';

        // Render presets
        renderPresets();

        // Update preview
        updateCardPreview();

        // Show modal
        if (modal) {
            modal.classList.remove('hidden');
        }

    } catch (error) {
        console.error('Error opening modal:', error);
        showError('Error loading theme: ' + error.message);
    }
}

/**
 * Close customization modal
 */
function closeModal() {
    if (modal) {
        modal.classList.add('hidden');
    }
    currentSubscriber = null;
    currentTheme = null;
}

/**
 * Update card preview in real-time
 */
function updateCardPreview() {
    if (!cardPreviewEl) return;

    const bgColor = themeBgInput.value;
    const txtColor = themeTxtInput.value;
    const pattern = themePatternSelect.value;
    const opacity = themeOpacitySlider.value;

    // Update card colors
    cardPreviewEl.style.backgroundColor = bgColor;
    cardPreviewEl.style.color = txtColor;

    // Update pattern
    const patternClass = `pattern-${pattern}`;
    cardPatternEl.className = `subscriber-card-pattern ${patternClass}`;
    cardPatternEl.style.opacity = pattern === 'none' ? 0 : (opacity / 100);

    // Update opacity display
    document.getElementById('opacityValue').textContent = opacity + '%';

    // Update hex values
    document.getElementById('themeBgHex').value = bgColor.toUpperCase();
    document.getElementById('themeTxtHex').value = txtColor.toUpperCase();
}

/**
 * Render preset theme buttons and highlight active one
 */
function renderPresets() {
    const presetsContainer = document.getElementById('themePresets');
    if (!presetsContainer) return;

    presetsContainer.innerHTML = THEME_PRESETS.map(preset => `
        <button type="button" class="theme-preset-btn ${isPresetActive(preset) ? 'selected' : ''}" 
                onclick="applyPreset('${preset.id}')">
            <span class="preset-color-dot" style="background-color: ${preset.bgColor}"></span>
            ${preset.name}
        </button>
    `).join('');
}

/**
 * Check if a preset is the active one
 */
function isPresetActive(preset) {
    if (!currentTheme) return false;
    return currentTheme.bgColor === preset.bgColor &&
           currentTheme.txtColor === preset.txtColor &&
           currentTheme.pattern === preset.pattern &&
           currentTheme.opacity === preset.opacity;
}

/**
 * Apply a preset theme
 */
function applyPreset(presetId) {
    const preset = THEME_PRESETS.find(p => p.id === presetId);
    if (!preset) return;

    themeBgInput.value = preset.bgColor;
    themeTxtInput.value = preset.txtColor;
    themePatternSelect.value = preset.pattern;
    themeOpacitySlider.value = preset.opacity;

    updateCardPreview();
    renderPresets();
}

/**
 * Save theme to database
 */
async function saveTheme() {
    if (!currentSubscriber) return;

    try {
        const payload = {
            account_id: currentSubscriber.account_id,
            bgColor: themeBgInput.value,
            txtColor: themeTxtInput.value,
            pattern: themePatternSelect.value,
            opacity: parseInt(themeOpacitySlider.value)
        };

        const response = await fetch('../admin_API/save_subscriber_card_theme.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const data = await response.json();

        if (!data.success) {
            showError('Failed to save theme: ' + data.message);
            return;
        }

        showSuccess('Card theme saved successfully!');
        closeModal();
        loadSubscribers(); // Refresh the list

    } catch (error) {
        console.error('Error saving theme:', error);
        showError('Error saving theme: ' + error.message);
    }
}

/**
 * Reset theme to default
 */
async function resetToDefault(accountId) {
    if (!confirm('Reset this subscriber\'s card theme to default?')) return;

    try {
        const payload = {
            account_id: accountId,
            bgColor: '#6366f1',
            txtColor: '#ffffff',
            pattern: 'waves',
            opacity: 15
        };

        const response = await fetch('../admin_API/save_subscriber_card_theme.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const data = await response.json();

        if (!data.success) {
            showError('Failed to reset theme: ' + data.message);
            return;
        }

        showSuccess('Card theme reset to default!');
        loadSubscribers();

    } catch (error) {
        console.error('Error resetting theme:', error);
        showError('Error resetting theme: ' + error.message);
    }
}

/**
 * Show success message
 */
function showSuccess(message) {
    // Using browser alert for now, can be replaced with toast notification
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #10b981;
        color: white;
        padding: 16px 24px;
        border-radius: 8px;
        font-weight: 600;
        z-index: 2000;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        animation: slideIn 0.3s ease;
    `;
    notification.textContent = message;
    document.body.appendChild(notification);

    setTimeout(() => notification.remove(), 3000);
}

/**
 * Show error message
 */
function showError(message) {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #ef4444;
        color: white;
        padding: 16px 24px;
        border-radius: 8px;
        font-weight: 600;
        z-index: 2000;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        animation: slideIn 0.3s ease;
    `;
    notification.textContent = message;
    document.body.appendChild(notification);

    setTimeout(() => notification.remove(), 3000);
}
