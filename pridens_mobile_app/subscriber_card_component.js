/**
 * Subscriber Card Component
 * Standalone component for displaying customized subscriber cards
 * Can be used in web, mobile web, or mobile apps
 */

class SubscriberCard {
    /**
     * Initialize subscriber card component
     * @param {string} containerId - ID of the container element
     * @param {object} options - Configuration options
     */
    constructor(containerId, options = {}) {
        this.container = document.getElementById(containerId);
        if (!this.container) {
            console.error(`Container with ID "${containerId}" not found`);
            return;
        }

        this.accountId = options.accountId;
        this.theme = options.theme || {
            bgColor: '#6366f1',
            txtColor: '#ffffff',
            pattern: 'waves',
            opacity: 15
        };
        this.points = options.points || 0;
        this.subscriberName = options.subscriberName || 'Card Holder';
        this.cardId = options.cardId || 'PR-0000001';
        this.expiryDate = options.expiryDate || '03/36';
        this.cardSize = options.cardSize || 'standard'; // 'compact', 'standard', 'large'

        this.render();
    }

    /**
     * Render the card HTML
     */
    render() {
        const dimensions = this.getCardDimensions();
        const patternOpacity = this.theme.pattern === 'none' ? 0 : (this.theme.opacity / 100);

        const cardHTML = `
            <div class="subscriber-card-container subscriber-card-${this.cardSize}" style="width: ${dimensions.width}px; height: ${dimensions.height}px;">
                <div class="subscriber-card-main" style="
                    background-color: ${this.theme.bgColor};
                    color: ${this.theme.txtColor};
                ">
                    <div class="subscriber-card-pattern pattern-${this.theme.pattern}" style="opacity: ${patternOpacity};"></div>
                    
                    <div class="subscriber-card-content">
                        <div class="subscriber-card-header">
                            <div class="subscriber-card-logo">Pridens.</div>
                            <div class="subscriber-card-status">ACTIVE</div>
                        </div>
                        
                        <div class="subscriber-card-points-section">
                            <div class="subscriber-card-points-label">Total Points</div>
                            <div class="subscriber-card-points-value">${this.formatNumber(this.points)}</div>
                        </div>
                    </div>
                    
                    <div class="subscriber-card-footer">
                        <div class="subscriber-card-id">${this.cardId}</div>
                        <div class="subscriber-card-holder">${this.subscriberName}</div>
                        <div class="subscriber-card-expiry">EXP ${this.expiryDate}</div>
                    </div>
                </div>
            </div>
        `;

        this.container.innerHTML = cardHTML;
        this.applyCardStyles();
    }

    /**
     * Apply dynamic card styles
     */
    applyCardStyles() {
        const style = document.createElement('style');
        const patternStyles = this.getPatternStyles();

        style.textContent = `
            ${patternStyles}
            
            .subscriber-card-container {
                position: relative;
                border-radius: 16px;
                box-shadow: 0 12px 30px rgba(0, 0, 0, 0.18);
                transition: transform 0.3s ease, box-shadow 0.3s ease;
            }

            .subscriber-card-container:active {
                transform: scale(0.98);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            }

            .subscriber-card-main {
                width: 100%;
                height: 100%;
                border-radius: 16px;
                padding: 16px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                position: relative;
                overflow: hidden;
            }

            .subscriber-card-pattern {
                position: absolute;
                inset: 0;
                pointer-events: none;
                mix-blend-mode: overlay;
            }

            .subscriber-card-content {
                position: relative;
                z-index: 1;
            }

            .subscriber-card-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 12px;
            }

            .subscriber-card-logo {
                font-size: 14px;
                font-weight: 700;
                letter-spacing: 1px;
            }

            .subscriber-card-status {
                background: rgba(255, 255, 255, 0.2);
                backdrop-filter: blur(8px);
                padding: 3px 8px;
                border-radius: 4px;
                font-size: 9px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.3px;
            }

            .subscriber-card-points-section {
                margin-top: 8px;
            }

            .subscriber-card-points-label {
                font-size: 9px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                opacity: 0.85;
                font-weight: 600;
            }

            .subscriber-card-points-value {
                font-size: 20px;
                font-weight: 800;
                margin-top: 2px;
            }

            .subscriber-card-footer {
                position: relative;
                z-index: 1;
                border-top: 1px solid rgba(255, 255, 255, 0.15);
                padding-top: 8px;
                display: flex;
                justify-content: space-between;
                align-items: flex-end;
                font-size: 9px;
                opacity: 0.9;
            }

            .subscriber-card-id {
                font-family: 'Courier New', monospace;
                font-weight: 600;
                letter-spacing: 1px;
            }

            .subscriber-card-holder {
                font-size: 8px;
                flex: 1;
                text-align: center;
                opacity: 0.8;
            }

            .subscriber-card-expiry {
                text-align: right;
            }

            /* Size Variants */
            .subscriber-card-compact .subscriber-card-logo { font-size: 12px; }
            .subscriber-card-compact .subscriber-card-points-value { font-size: 16px; }
            .subscriber-card-compact { border-radius: 12px !important; }

            .subscriber-card-standard .subscriber-card-main { padding: 16px; }

            .subscriber-card-large .subscriber-card-logo { font-size: 16px; }
            .subscriber-card-large .subscriber-card-points-value { font-size: 28px; }
            .subscriber-card-large .subscriber-card-main { padding: 24px; }

            /* Responsive */
            @media (max-width: 480px) {
                .subscriber-card-main { padding: 12px; }
                .subscriber-card-header { margin-bottom: 10px; }
            }
        `;

        document.head.appendChild(style);
    }

    /**
     * Get card dimensions based on size preset
     */
    getCardDimensions() {
        const sizes = {
            'compact': { width: 280, height: 176 },
            'standard': { width: 340, height: 214 },
            'large': { width: 400, height: 252 }
        };
        return sizes[this.cardSize] || sizes['standard'];
    }

    /**
     * Get pattern CSS based on pattern type
     */
    getPatternStyles() {
        const patterns = {
            'waves': `
                .pattern-waves {
                    background: url("data:image/svg+xml,%3Csvg width='100%25' height='100%25' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 120 Q 150 80 300 120 T 900 120' fill='none' stroke='white' stroke-width='2'/%3E%3C/svg%3E");
                }
            `,
            'geometric': `
                .pattern-geometric {
                    background: repeating-linear-gradient(45deg, rgba(255,255,255,0.14) 0px, rgba(255,255,255,0.14) 2px, transparent 2px, transparent 10px);
                }
            `,
            'dots': `
                .pattern-dots {
                    background: radial-gradient(rgba(255,255,255,0.22) 1px, transparent 1px);
                    background-size: 10px 10px;
                }
            `,
            'stripes': `
                .pattern-stripes {
                    background: repeating-linear-gradient(135deg, rgba(255,255,255,0.18) 0px, rgba(255,255,255,0.18) 8px, transparent 8px, transparent 16px);
                }
            `,
            'diagonal': `
                .pattern-diagonal {
                    background: repeating-linear-gradient(45deg, rgba(255,255,255,0.14) 0px, rgba(255,255,255,0.14) 1px, transparent 1px, transparent 8px);
                }
            `,
            'stars': `
                .pattern-stars {
                    background: radial-gradient(circle, rgba(255,255,255,0.25) 1px, transparent 1px);
                    background-size: 20px 20px;
                    background-position: 0 0, 10px 10px;
                }
            `,
            'none': `
                .pattern-none {
                    background: transparent;
                }
            `
        };

        return Object.values(patterns).join('\n');
    }

    /**
     * Format large numbers with commas
     */
    formatNumber(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    /**
     * Update card data dynamically
     */
    update(options) {
        if (options.points !== undefined) this.points = options.points;
        if (options.theme !== undefined) this.theme = { ...this.theme, ...options.theme };
        if (options.subscriberName !== undefined) this.subscriberName = options.subscriberName;
        if (options.cardId !== undefined) this.cardId = options.cardId;
        if (options.expiryDate !== undefined) this.expiryDate = options.expiryDate;

        this.render();
    }

    /**
     * Load theme from API
     */
    async loadTheme() {
        if (!this.accountId) {
            console.error('Account ID is required to load theme');
            return false;
        }

        try {
            const response = await fetch(`../admin_API/get_subscriber_card_theme.php?account_id=${this.accountId}`);
            const data = await response.json();

            if (data.success) {
                this.theme = data.theme;
                this.render();
                return true;
            } else {
                console.error('Failed to load theme:', data.message);
                return false;
            }
        } catch (error) {
            console.error('Error loading theme:', error);
            return false;
        }
    }
}

// Export for use in modules/bundlers
if (typeof module !== 'undefined' && module.exports) {
    module.exports = SubscriberCard;
}
