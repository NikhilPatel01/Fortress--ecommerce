<footer class="bg-surface border-t border-white/5 pt-16 pb-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-12">
            <!-- Brand -->
            <div>
                <a href="index.php" class="flex items-center gap-2 text-xl font-bold tracking-tighter text-white mb-6">
                    <i data-lucide="shield-check" class="text-primary w-6 h-6"></i>
                    FORTRESS
                </a>
                <p class="text-gray-400 text-sm leading-relaxed mb-6">
                    Your ultimate destination for premium products that stand the test of time. Secure, stylish, and superior craftsmanship in every detail.
                </p>
                <div class="flex gap-4">
                    <a href="#" class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center text-gray-400 hover:bg-primary/20 hover:text-primary transition-all">
                        <i data-lucide="facebook" class="w-5 h-5"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center text-gray-400 hover:bg-primary/20 hover:text-primary transition-all">
                        <i data-lucide="twitter" class="w-5 h-5"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center text-gray-400 hover:bg-primary/20 hover:text-primary transition-all">
                        <i data-lucide="instagram" class="w-5 h-5"></i>
                    </a>
                </div>
            </div>

            <!-- Quick Links -->
            <div>
                <h3 class="text-white font-semibold mb-6">Quick Links</h3>
                <ul class="space-y-4">
                    <li><a href="about.php" class="text-gray-400 hover:text-primary text-sm transition-colors">About Us</a></li>
                    <li><a href="contact.php" class="text-gray-400 hover:text-primary text-sm transition-colors">Contact Us</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-primary text-sm transition-colors">Shipping & Returns</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-primary text-sm transition-colors">Privacy Policy</a></li>
                </ul>
            </div>

            <!-- Shop Categories -->
            <div>
                <h3 class="text-white font-semibold mb-6">Categories</h3>
                <ul class="space-y-4">
                    <li><a href="shop.php?category_id=1" class="text-gray-400 hover:text-primary text-sm transition-colors">Electronics</a></li>
                    <li><a href="shop.php?category_id=2" class="text-gray-400 hover:text-primary text-sm transition-colors">Apparel</a></li>
                    <li><a href="shop.php?category_id=3" class="text-gray-400 hover:text-primary text-sm transition-colors">Home & Garden</a></li>
                    <li><a href="shop.php?category_id=4" class="text-gray-400 hover:text-primary text-sm transition-colors">Sports & Outdoors</a></li>
                </ul>
            </div>

            <!-- Newsletter -->
            <div>
                <h3 class="text-white font-semibold mb-6">Join Our Newsletter</h3>
                <p class="text-gray-400 text-sm mb-6">Subscribe to get special offers, free giveaways, and once-in-a-lifetime deals.</p>
                <form class="flex gap-2" onsubmit="event.preventDefault();">
                    <input type="email" placeholder="Email address" 
                           class="bg-white/5 border border-white/10 rounded-lg px-4 py-2 text-sm text-white outline-none focus:border-primary/50 flex-grow transition-all">
                    <button type="button" class="bg-primary text-secondary px-4 py-2 rounded-lg text-sm font-bold hover:bg-yellow-400 transition-colors">
                        Join
                    </button>
                </form>
            </div>
        </div>

        <div class="pt-8 border-t border-white/5 flex flex-col md:flex-row justify-between items-center gap-4">
            <p class="text-gray-500 text-xs text-center md:text-left">
                &copy; <?= date('Y') ?> Fortress. All rights reserved. Designed for the bold.
            </p>
            <div class="flex gap-6">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/5e/Visa_Inc._logo.svg/2560px-Visa_Inc._logo.svg.png" alt="Visa" class="h-4 opacity-50 grayscale hover:grayscale-0 transition-all cursor-pointer">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2a/Mastercard-logo.svg/1280px-Mastercard-logo.svg.png" alt="Mastercard" class="h-4 opacity-50 grayscale hover:grayscale-0 transition-all cursor-pointer">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/b5/PayPal.svg/1200px-PayPal.svg.png" alt="Paypal" class="h-4 opacity-50 grayscale hover:grayscale-0 transition-all cursor-pointer">
            </div>
        </div>
    </div>
</footer>

<!-- AI Chatbot Floating UI -->
<div id="chatbot-container" class="fixed bottom-8 right-8 z-[9999]">
    <!-- Trigger Button -->
    <button id="chatbot-toggle" class="w-16 h-16 bg-primary text-secondary rounded-2xl shadow-2xl flex items-center justify-center hover:scale-110 active:scale-95 transition-all group overflow-hidden">
        <i data-lucide="message-square" class="w-8 h-8 group-hover:hidden animate-fade-in"></i>
        <i data-lucide="shield-alert" class="w-8 h-8 hidden group-hover:block animate-pulse"></i>
    </button>

    <!-- Chat Window -->
    <div id="chatbot-window" class="hidden absolute bottom-20 right-0 w-[400px] h-[550px] glass border border-white/10 rounded-[40px] shadow-2xl flex-col animate-fade-in overflow-hidden transform transition-all duration-300 origin-bottom-right">
        <div class="px-8 py-6 border-b border-white/5 bg-white/[0.02] flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="w-2 h-2 rounded-full bg-primary animate-ping"></div>
                <h3 class="text-white font-black uppercase tracking-widest text-sm italic">Fortress Support</h3>
            </div>
            <button id="chatbot-close" class="text-gray-500 hover:text-white transition-colors">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <div id="chatbot-messages" class="flex-1 p-8 overflow-y-auto space-y-6 custom-scrollbar">
            <div class="flex gap-3">
                <div class="w-8 h-8 rounded-lg bg-primary/10 flex items-center justify-center text-primary flex-shrink-0">
                    <i data-lucide="bot" class="w-5 h-5"></i>
                </div>
                <div class="bg-white/5 border border-white/5 p-4 rounded-2xl rounded-tl-none text-sm text-gray-300 leading-relaxed">
                    Hello! I'm your digital assistant. How can I help you today?
                </div>
            </div>
            
            <div id="chatbot-options" class="flex flex-col gap-2 mt-4 border-t border-white/5 pt-4">
                <p class="text-xs text-gray-500 font-bold uppercase tracking-widest mb-1">Frequently Asked</p>
                <button class="faq-btn bg-white/5 border border-white/10 text-xs text-gray-300 px-4 py-2.5 rounded-xl hover:bg-primary hover:text-secondary font-medium transition-all text-left shadow-sm" data-answer="You can track your order in your Order History section.">Where is my order?</button>
                <button class="faq-btn bg-white/5 border border-white/10 text-xs text-gray-300 px-4 py-2.5 rounded-xl hover:bg-primary hover:text-secondary font-medium transition-all text-left shadow-sm" data-answer="You can track your order in your Order History section.">How can I track my order?</button>
                <button class="faq-btn bg-white/5 border border-white/10 text-xs text-gray-300 px-4 py-2.5 rounded-xl hover:bg-primary hover:text-secondary font-medium transition-all text-left shadow-sm" data-answer="We support Cash on Delivery and Razorpay.">What payment methods are available?</button>
                <button class="faq-btn bg-white/5 border border-white/10 text-xs text-gray-300 px-4 py-2.5 rounded-xl hover:bg-primary hover:text-secondary font-medium transition-all text-left shadow-sm" data-answer="Delivery usually takes 3–7 business days.">How long does delivery take?</button>
                <button class="faq-btn bg-white/5 border border-white/10 text-xs text-gray-300 px-4 py-2.5 rounded-xl hover:bg-primary hover:text-secondary font-medium transition-all text-left shadow-sm" data-answer="You can contact us from the Contact page.">How do I contact support?</button>
            </div>
        </div>

        <div class="p-6 bg-white/[0.02] border-t border-white/5">
            <form id="chatbot-form" class="flex gap-2">
                <input type="text" id="chatbot-input" placeholder="Type a message..." 
                       class="flex-1 bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-sm text-white outline-none focus:border-primary/50 transition-all">
                <button type="submit" class="bg-primary text-secondary p-3 rounded-xl hover:bg-yellow-400 transition-colors shadow-lg">
                    <i data-lucide="send" class="w-5 h-5"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    // Safe initialization incase of missing icons
    try {
        lucide.createIcons();
    } catch (e) {
        console.warn("Lucide icons initialization issue: ", e);
    }

    // Chatbot Logic
    const toggle = document.getElementById('chatbot-toggle');
    const windowEl = document.getElementById('chatbot-window');
    const close = document.getElementById('chatbot-close');
    const form = document.getElementById('chatbot-form');
    const input = document.getElementById('chatbot-input');
    const messages = document.getElementById('chatbot-messages');
    const faqs = document.querySelectorAll('.faq-btn');
    const optionsContainer = document.getElementById('chatbot-options');

    // Make smooth sliding popup
    toggle.onclick = () => {
        if (windowEl.classList.contains('hidden')) {
            windowEl.classList.remove('hidden');
            // Small delay to allow display:block to apply before animating opacity/transform
            setTimeout(() => {
                windowEl.classList.add('flex', 'opacity-100', 'scale-100');
                windowEl.classList.remove('opacity-0', 'scale-95');
            }, 10);
        } else {
            windowEl.classList.remove('opacity-100', 'scale-100');
            windowEl.classList.add('opacity-0', 'scale-95');
            setTimeout(() => {
                windowEl.classList.add('hidden');
                windowEl.classList.remove('flex');
            }, 300);
        }
    };

    close.onclick = () => {
        windowEl.classList.remove('opacity-100', 'scale-100');
        windowEl.classList.add('opacity-0', 'scale-95');
        setTimeout(() => {
            windowEl.classList.add('hidden');
            windowEl.classList.remove('flex');
        }, 300);
    };

    // Predefined Interactions
    faqs.forEach(btn => {
        btn.onclick = () => {
            const question = btn.textContent;
            const answer = btn.getAttribute('data-answer');
            processInteraction(question, answer);
        };
    });

    form.onsubmit = (e) => {
        e.preventDefault();
        const msg = input.value.trim();
        if (!msg) return;
        
        let answer = "I am a simple bot. Please select from the queries above.";
        faqs.forEach(btn => {
            if (btn.textContent.toLowerCase().includes(msg.toLowerCase())) {
                answer = btn.getAttribute('data-answer');
            }
        });
        
        processInteraction(msg, answer);
        input.value = '';
    };

    function processInteraction(question, answer) {
        appendMessage('user', question);
        
        // Hide predefined options during chat
        if (optionsContainer) {
            optionsContainer.style.display = 'none';
        }

        // Typing indicator simulation
        const typing = appendMessage('bot', `<div class="flex gap-1 items-center h-4"><span class="w-1.5 h-1.5 bg-primary/50 rounded-full animate-bounce"></span><span class="w-1.5 h-1.5 bg-primary/50 rounded-full animate-bounce" style="animation-delay: 0.1s"></span><span class="w-1.5 h-1.5 bg-primary/50 rounded-full animate-bounce" style="animation-delay: 0.2s"></span></div>`);
        
        setTimeout(() => {
            typing.remove();
            appendMessage('bot', answer);
            
            // Show options again after 2 seconds
            setTimeout(() => {
                if (optionsContainer) {
                    optionsContainer.style.display = 'flex';
                    messages.appendChild(optionsContainer); // move to bottom
                    messages.scrollTop = messages.scrollHeight;
                }
            }, 2000);
        }, 600);
    }

    function appendMessage(role, text) {
        const div = document.createElement('div');
        div.className = 'flex gap-3 ' + (role === 'user' ? 'flex-row-reverse' : 'animate-fade-in');
        div.innerHTML = `
            <div class="w-8 h-8 rounded-lg bg-${role === 'user' ? 'white/10' : 'primary/10'} flex items-center justify-center text-${role === 'user' ? 'gray-400' : 'primary'} flex-shrink-0 transform transition-transform hover:scale-110">
                <i data-lucide="${role === 'user' ? 'user' : 'bot'}" class="w-5 h-5"></i>
            </div>
            <div class="bg-white/${role === 'user' ? '10' : '5'} border border-white/5 p-4 rounded-2xl ${role === 'user' ? 'rounded-tr-none text-white shadow-xl shadow-white/5' : 'rounded-tl-none text-gray-300 shadow-xl shadow-black/50'} text-sm leading-relaxed max-w-[85%]">
                ${text}
            </div>
        `;
        messages.appendChild(div);
        messages.scrollTop = messages.scrollHeight;
        
        try {
            lucide.createIcons();
        } catch(e) {}
        
        return div;
    }
    
    // Initial class setup for animation
    windowEl.classList.add('opacity-0', 'scale-95');

    // --- AJAX ADD TO CART LOIGC ---
    document.addEventListener('click', function(e) {
        const addToCartLink = e.target.closest('a[href*="cart.php?action=add"]');
        if (addToCartLink) {
            e.preventDefault();
            const url = addToCartLink.href;
            handleAddToCart(url);
        }
    });

    document.addEventListener('submit', function(e) {
        const addToCartForm = e.target.closest('form[action*="cart.php?action=add"]');
        if (addToCartForm) {
            e.preventDefault();
            const formData = new FormData(addToCartForm);
            formData.append('ajax', '1');
            const url = addToCartForm.action;
            handleAddToCart(url, formData);
        }
    });

    async function handleAddToCart(url, formData = null) {
        try {
            // Show loading state if it's a form button
            let btn = null;
            if (formData) {
                const forms = document.querySelectorAll('form[action*="cart.php?action=add"]');
                forms.forEach(f => {
                    if (f.action.includes(url) || url.includes(f.action)) {
                        btn = f.querySelector('button[type="submit"]');
                    }
                });
            }

            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i> Processing...';
                lucide.createIcons();
            }

            const options = {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            };

            if (formData) {
                options.body = formData;
            } else {
                // For links, add ajax=1 to URL
                const ajaxUrl = new URL(url, window.location.origin);
                ajaxUrl.searchParams.append('ajax', '1');
                url = ajaxUrl.toString();
            }

            const response = await fetch(url, options);
            const data = await response.json();

            if (data.success) {
                updateCartUI(data.cart_count);
                showNotification(data.message || 'Added to cart!', 'success');
            } else {
                showNotification(data.message || 'Failed to add item.', 'error');
            }

            // Reset button
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i data-lucide="shopping-cart-add" class="w-6 h-6"></i> Add to Cart';
                lucide.createIcons();
            }
        } catch (error) {
            console.error('Cart Error:', error);
            showNotification('Authentication required or connection error.', 'error');
        }
    }

    function updateCartUI(count) {
        const cartCountEl = document.getElementById('cart-count');
        if (cartCountEl) {
            cartCountEl.textContent = count;
            if (count > 0) {
                cartCountEl.classList.remove('hidden');
                // Play notification animation
                cartCountEl.classList.add('animate-bounce');
                setTimeout(() => cartCountEl.classList.remove('animate-bounce'), 1000);
            } else {
                cartCountEl.classList.add('hidden');
            }
        }
    }

    function showNotification(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `fixed bottom-10 left-1/2 -translate-x-1/2 z-[10000] px-8 py-4 rounded-[24px] shadow-2xl flex items-center gap-4 animate-fade-in glass border border-white/10 transition-all duration-500 transform translate-y-10 opacity-0`;
        
        const iconColor = type === 'success' ? 'text-primary' : 'text-red-400';
        const iconName = type === 'success' ? 'shield-check' : 'shield-alert';
        
        toast.innerHTML = `
            <div class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center ${iconColor}">
                <i data-lucide="${iconName}" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none mb-1 capitalize">${type}!</p>
                <p class="text-gray-400 text-xs font-medium">${message}</p>
            </div>
        `;
        
        document.body.appendChild(toast);
        lucide.createIcons();
        
        // Trigger animation
        setTimeout(() => {
            toast.classList.remove('translate-y-10', 'opacity-0');
        }, 10);
        
        // Remove
        setTimeout(() => {
            toast.classList.add('translate-y-10', 'opacity-0');
            setTimeout(() => toast.remove(), 500);
        }, 4000);
    }
</script>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(250,204,21,0.2); border-radius: 10px; }
</style>
</body>
</html>
