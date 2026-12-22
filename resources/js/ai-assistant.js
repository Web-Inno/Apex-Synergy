function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function defaultCards() {
    return {
        restaurant_cards: [],
        food_cards: [],
        order_cards: [],
        confirmation_cards: [],
    };
}

export function huhuAiAssistant(config = {}) {
    return {
        urls: config.urls || {},
        isCustomer: Boolean(config.isCustomer),
        loginUrl: config.loginUrl || '/login',
        maxLength: Number(config.maxLength || 1000),

        open: false,
        loadedHistory: false,
        enabled: true,
        loadingHistory: false,
        sending: false,
        input: '',
        error: '',
        messages: [],
        confirmBusyToken: null,
        editedTicketText: {},
        pendingReplaceToken: null,

        quickPrompts: [
            { label: 'Find Restaurants', text: 'Show me approved restaurants currently open on HuHu.' },
            { label: 'Explore Food', text: 'What popular food items are available right now?' },
            { label: 'Recommend Food', text: 'Recommend tasty dishes under 5,000 MMK.' },
            { label: 'Track My Order', text: 'What is the status of my latest order?' },
            { label: 'Payment Help', text: 'What payment methods and cancellation rules does HuHu support?' },
            { label: 'Talk to Support', text: 'I need help from HuHu customer support regarding an issue.' },
        ],

        async toggle() {
            this.open = !this.open;
            if (this.open) {
                if (!this.loadedHistory) {
                    await this.loadHistory();
                }
                this.$nextTick(() => this.$refs.chatInput?.focus());
            }
        },

        close() {
            this.open = false;
        },

        headers() {
            return {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(),
            };
        },

        async loadHistory() {
            if (!this.urls.history) return;
            this.loadingHistory = true;
            this.error = '';
            try {
                const res = await window.axios.get(this.urls.history, { headers: this.headers() });
                this.enabled = Boolean(res.data?.enabled ?? true);
                this.messages = Array.isArray(res.data?.messages) ? res.data.messages : [];
                this.loadedHistory = true;
                this.scrollToBottom();
            } catch (err) {
                this.error = err?.response?.data?.message || 'Unable to connect to HuHu AI right now.';
            } finally {
                this.loadingHistory = false;
            }
        },

        async sendQuickPrompt(text) {
            this.input = text;
            await this.send();
        },

        async send() {
            const text = String(this.input || '').trim();
            if (!text || this.sending) return;

            this.error = '';
            this.input = '';
            this.sending = true;

            const tempId = `local-${Date.now()}`;
            this.messages.push({
                id: tempId,
                role: 'user',
                content: text,
                cards: defaultCards(),
            });
            this.scrollToBottom();

            try {
                const res = await window.axios.post(
                    this.urls.chat,
                    { message: text },
                    { headers: this.headers() }
                );

                const reply = res.data?.reply || 'Sorry, I could not generate a response.';
                const cards = res.data?.cards || defaultCards();

                (cards.confirmation_cards || []).forEach((card) => {
                    if (card.type === 'create_support_ticket' && card.token) {
                        this.editedTicketText[card.token] = card.description || '';
                    }
                });

                this.messages.push({
                    id: `ai-${Date.now()}`,
                    role: 'assistant',
                    content: reply,
                    cards,
                });
                this.scrollToBottom();
            } catch (err) {
                const status = err?.response?.status;
                const serverReply = err?.response?.data?.reply || err?.response?.data?.message;

                if (status === 429) {
                    this.error = serverReply || 'Too many requests. Please wait a moment and try again.';
                } else if (status === 503) {
                    this.messages.push({
                        id: `ai-err-${Date.now()}`,
                        role: 'assistant',
                        content: serverReply || 'HuHu AI Assistant is temporarily unavailable. Please browse Restaurants or Orders directly.',
                        cards: defaultCards(),
                    });
                } else {
                    this.error = serverReply || 'Could not reach HuHu AI Assistant. Please try again.';
                }
                this.scrollToBottom();
            } finally {
                this.sending = false;
                this.$nextTick(() => this.$refs.chatInput?.focus());
            }
        },

        async clearConversation() {
            if (!this.urls.clear || this.sending) return;
            this.error = '';
            try {
                await window.axios.delete(this.urls.clear, { headers: this.headers() });
                this.messages = [];
                this.editedTicketText = {};
                this.pendingReplaceToken = null;
            } catch (err) {
                this.error = err?.response?.data?.message || 'Could not clear conversation.';
            }
        },

        async requestAddToCart(item) {
            if (!this.isCustomer) {
                window.location.href = this.loginUrl;
                return;
            }
            if (!this.urls.prepareCart || this.sending) return;
            this.error = '';
            try {
                const res = await window.axios.post(
                    this.urls.prepareCart,
                    {
                        branch_id: item.branch_id,
                        menu_item_id: item.menu_item_id,
                        quantity: 1,
                    },
                    { headers: this.headers() }
                );
                const card = res.data?.confirmation_card;
                if (card) {
                    this.messages.push({
                        id: `confirm-${Date.now()}`,
                        role: 'assistant',
                        content: 'Please review and confirm before I add this item to your HuHu cart:',
                        cards: {
                            food_cards: [],
                            order_cards: [],
                            confirmation_cards: [card],
                        },
                    });
                    this.scrollToBottom();
                }
            } catch (err) {
                this.error = err?.response?.data?.message || 'Unable to prepare cart item.';
            }
        },

        async confirmPendingAction(card, replaceCart = false) {
            if (!card?.token || this.confirmBusyToken) return;
            this.confirmBusyToken = card.token;
            this.error = '';

            const payload = {
                token: card.token,
            };

            if (card.type === 'add_to_cart') {
                payload.replace_cart = Boolean(replaceCart || card.requires_cart_replace);
            } else if (card.type === 'create_support_ticket') {
                payload.description = this.editedTicketText[card.token] ?? card.description;
            }

            try {
                const res = await window.axios.post(this.urls.confirmAction, payload, {
                    headers: this.headers(),
                });

                card._confirmed = true;
                card._resultMessage = res.data?.message || 'Action confirmed.';
                card._checkoutUrl = res.data?.checkout_url || null;
                card._cartUrl = res.data?.cart_url || null;
                card._ticketId = res.data?.ticket?.id || null;
                this.pendingReplaceToken = null;

                this.messages.push({
                    id: `confirmed-${Date.now()}`,
                    role: 'assistant',
                    content: card._resultMessage,
                    cards: defaultCards(),
                });
                this.scrollToBottom();
            } catch (err) {
                const status = err?.response?.status;
                if (status === 409 && err?.response?.data?.requires_cart_replace) {
                    card.requires_cart_replace = true;
                    this.pendingReplaceToken = card.token;
                    this.error = err.response.data.message || 'Please confirm replacing your current cart.';
                } else {
                    this.error = err?.response?.data?.message || 'Could not confirm this action.';
                }
            } finally {
                this.confirmBusyToken = null;
            }
        },

        formatMoney(val) {
            const num = Number(val);
            if (!Number.isFinite(num)) return String(val ?? '0') + ' MMK';
            return `${new Intl.NumberFormat().format(num)} MMK`;
        },

        formatContent(content) {
            const escaped = String(content ?? '').replace(/[&<>"']/g, (char) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            })[char]);

            return escaped
                .replace(/\*\*([\s\S]+?)\*\*/g, '<strong>$1</strong>')
                .replace(/\n/g, '<br>');
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const el = this.$refs.messagesContainer;
                if (el) el.scrollTop = el.scrollHeight;
            });
        },
    };
}
