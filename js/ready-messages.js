// Ready Messages Management System
// نظام إدارة الرسائل الجاهزة

class ReadyMessagesManager {
    constructor() {
        this.messages = {};
        this.isLoading = false;
        this.init();
    }

    init() {
        this.createFloatingParticles();
        this.setupEventListeners();
        this.loadMessages();
        this.loadMessagesList();
        this.animateStageCards();
        this.startTypingAnimation();
    }

    

    setupEventListeners() {
        // Save button event listeners
        document.querySelectorAll('.save-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const stageCard = e.target.closest('.stage-card');
                const stage = stageCard.dataset.stage;
                this.saveMessage(stage, stageCard);
            });
        });

        // Character counter for textareas
        document.querySelectorAll('.message-content').forEach(textarea => {
            textarea.addEventListener('input', (e) => {
                this.updateCharacterCount(e.target);
            });
        });

        // Floating action button
        const floatingBtn = document.querySelector('.floating-action-btn');
        if (floatingBtn) {
            floatingBtn.addEventListener('click', () => {
                this.showCustomTemplateModal();
            });
        }
        
        // Refresh messages button
        const refreshBtn = document.getElementById('refreshMessagesBtn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                this.loadMessagesList();
            });
        }
    }

    async loadMessages() {
        try {
            const formData = new FormData();
            formData.append('action', 'get_messages');

            const response = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.messages = data.messages;
                this.populateMessages();
                this.updateStatistics();
            } else {
                this.showNotification('خطأ في تحميل الرسائل: ' + data.message, 'error');
            }
        } catch (error) {
            console.error('Error loading messages:', error);
            this.showNotification('خطأ في الاتصال بالخادم', 'error');
        }
    }

    populateMessages() {
    Object.keys(this.messages).forEach(stage => {
        const stageCard = document.querySelector(`[data-stage="${stage}"]`);
        if (stageCard && this.messages[stage]) {
            const titleInput = stageCard.querySelector('.template-name');
            const contentTextarea = stageCard.querySelector('.message-content');

            if (titleInput) {
                titleInput.value = this.messages[stage].message_title || '';
            }

            if (contentTextarea) {
                contentTextarea.value = this.messages[stage].message_content || '';
                this.updateCharacterCount(contentTextarea);
            }
        }
    });
}


    async saveMessage(stage, stageCard) {
        const templateName = stageCard.querySelector('.template-name').value.trim();
        const messageContent = stageCard.querySelector('.message-content').value.trim();
        const saveBtn = stageCard.querySelector('.save-btn');

        if (!messageContent) {
            this.showNotification('يرجى إدخال محتوى الرسالة', 'error');
            return;
        }

        if (messageContent.length > 500) {
            this.showNotification('محتوى الرسالة يجب أن يكون أقل من 500 حرف', 'error');
            return;
        }

        // Show loading state
        saveBtn.classList.add('saving');
        saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin ml-2"></i>جاري الحفظ...';
        saveBtn.disabled = true;

        try {
            const formData = new FormData();
            formData.append('action', 'save_message');
            formData.append('stage', stage);
            formData.append('template_name', templateName);
            formData.append('message_content', messageContent);

            const response = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.showNotification('تم حفظ الرسالة بنجاح', 'success');
                this.messages[stage] = {
                    template_name: templateName,
                    message_content: messageContent,
                    stage: stage,
                    is_active: 1
                };
                this.updateStatistics();
                this.createConfettiEffect(saveBtn);
                
                // Refresh messages list
                this.loadMessagesList();
            } else {
                this.showNotification('خطأ في حفظ الرسالة: ' + data.message, 'error');
            }
        } catch (error) {
            console.error('Error saving message:', error);
            this.showNotification('خطأ في الاتصال بالخادم', 'error');
        } finally {
            // Reset button state
            saveBtn.classList.remove('saving');
            saveBtn.innerHTML = '<i class="fas fa-save ml-2"></i>حفظ الرسالة';
            saveBtn.disabled = false;
        }
    }

    updateCharacterCount(textarea) {
        const maxLength = 500;
        const currentLength = textarea.value.length;
        const counterElement = textarea.parentNode.querySelector('.character-count');
        
        if (counterElement) {
            counterElement.textContent = `${currentLength} / ${maxLength} حرف`;
            
            if (currentLength > maxLength * 0.9) {
                counterElement.style.color = '#EF4444';
            } else if (currentLength > maxLength * 0.7) {
                counterElement.style.color = '#F59E0B';
            } else {
                counterElement.style.color = 'rgba(255, 255, 255, 0.6)';
            }
        }
    }

    updateStatistics() {
        const stages = {
            'initial_contact': 'stat-initial',
            'understanding_needs': 'stat-understanding',
            'proposal': 'stat-proposal',
            'followup': 'stat-followup',
            'client_acquired': 'stat-acquired'
        };

        Object.keys(stages).forEach(stage => {
            const statElement = document.getElementById(stages[stage]);
            if (statElement) {
                const hasMessage = this.messages[stage] && this.messages[stage].message_content;
                const characterCount = hasMessage ? this.messages[stage].message_content.length : 0;
                statElement.textContent = characterCount;
                
                // Animate counter
                statElement.style.transform = 'scale(1.2)';
                setTimeout(() => {
                    statElement.style.transform = 'scale(1)';
                }, 200);
            }
        });
    }

    animateStageCards() {
        const cards = document.querySelectorAll('.stage-card');
        
        cards.forEach((card, index) => {
            setTimeout(() => {
                card.classList.add('show');
                console.log(card);
            }, index * 150);
        });
    }

    startTypingAnimation() {
        const title = document.querySelector('.typing-animation');
        if (title) {
            title.style.width = '0';
            setTimeout(() => {
                title.style.width = '100%';
            }, 500);
        }
    }

    showNotification(message, type = 'success') {
        const notification = document.getElementById('notification');
        notification.textContent = message;
        notification.className = `notification ${type} show`;
        
        setTimeout(() => {
            notification.classList.remove('show');
        }, 3000);
    }

    createConfettiEffect(element) {
        const rect = element.getBoundingClientRect();
        const colors = ['#9333EA', '#7C3AED', '#8B5CF6', '#A855F7', '#C084FC'];
        
        for (let i = 0; i < 15; i++) {
            const confetti = document.createElement('div');
            confetti.style.position = 'fixed';
            confetti.style.left = rect.left + rect.width / 2 + 'px';
            confetti.style.top = rect.top + rect.height / 2 + 'px';
            confetti.style.width = '8px';
            confetti.style.height = '8px';
            confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
            confetti.style.borderRadius = '50%';
            confetti.style.pointerEvents = 'none';
            confetti.style.zIndex = '9999';
            
            document.body.appendChild(confetti);
            
            const angle = (Math.PI * 2 * i) / 15;
            const velocity = 100 + Math.random() * 50;
            const vx = Math.cos(angle) * velocity;
            const vy = Math.sin(angle) * velocity;
            
            confetti.animate([
                {
                    transform: 'translate(0, 0) scale(1)',
                    opacity: 1
                },
                {
                    transform: `translate(${vx}px, ${vy}px) scale(0)`,
                    opacity: 0
                }
            ], {
                duration: 1000,
                easing: 'cubic-bezier(0.25, 0.46, 0.45, 0.94)'
            }).onfinish = () => {
                confetti.remove();
            };
        }
    }

    createFloatingParticles() {
        const particlesContainer = document.querySelector('.floating-particles');
        if (!particlesContainer) return;
        
        for (let i = 0; i < 20; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.top = Math.random() * 100 + '%';
            particle.style.width = (Math.random() * 4 + 2) + 'px';
            particle.style.height = particle.style.width;
            particle.style.animationDelay = Math.random() * 6 + 's';
            particle.style.animationDuration = (Math.random() * 3 + 3) + 's';
            particlesContainer.appendChild(particle);
        }
    }

    showCustomTemplateModal() {
        // Create and show custom template modal
        const modal = document.createElement('div');
        modal.className = 'modal-overlay';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>إنشاء قالب مخصص</h3>
                    <button class="close-btn" onclick="this.parentElement.parentElement.parentElement.remove()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>المرحلة:</label>
                        <select id="customTemplateStage" style="width: 100%; padding: 12px 16px; background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 10px; color: white; font-size: 14px;">
                            <option value="initial_contact">جمع البيانات</option>
                            <option value="understanding_needs">فهم الاحتياجات</option>
                            <option value="proposal">تقديم عرض</option>
                            <option value="followup">متابعة العميل</option>
                            <option value="client_acquired">اكتساب العميل</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>اسم القالب:</label>
                        <input type="text" id="customTemplateName" placeholder="أدخل اسم القالب">
                    </div>
                    <div class="form-group">
                        <label>محتوى الرسالة:</label>
                        <textarea id="customTemplateContent" placeholder="أدخل محتوى الرسالة" rows="5"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn-secondary" onclick="this.parentElement.parentElement.parentElement.remove()">إلغاء</button>
                    <button class="btn-primary" id="saveCustomBtn">حفظ القالب</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        // Add event listener for save button
        const saveBtn = modal.querySelector('#saveCustomBtn');
        saveBtn.addEventListener('click', () => {
            this.saveCustomTemplate(modal);
        });
        
        // Add click outside to close
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });
    }

    async saveCustomTemplate(modal) {
        const stage = document.getElementById('customTemplateStage').value;
        const name = document.getElementById('customTemplateName').value;
        const content = document.getElementById('customTemplateContent').value;
        
        if (!stage || !name || !content) {
            this.showNotification('يرجى ملء جميع الحقول', 'error');
            return;
        }
        
        const saveBtn = modal.querySelector('#saveCustomBtn');
        saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الحفظ...';
        saveBtn.disabled = true;
        
        try {
            const formData = new FormData();
            formData.append('action', 'save_message');
            formData.append('stage', stage);
            formData.append('template_name', name);
            formData.append('message_content', content);

            const response = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.showNotification('تم حفظ القالب المخصص بنجاح', 'success');
                modal.remove();
                
                // Update the corresponding stage card
                const stageCard = document.querySelector(`[data-stage="${stage}"]`);
                if (stageCard) {
                    const templateNameInput = stageCard.querySelector('.template-name');
                    const messageContentTextarea = stageCard.querySelector('.message-content');
                    
                    if (templateNameInput) templateNameInput.value = name;
                    if (messageContentTextarea) {
                        messageContentTextarea.value = content;
                        this.updateCharacterCount(messageContentTextarea);
                    }
                }
                
                // Update messages object and statistics
                this.messages[stage] = {
                    template_name: name,
                    message_content: content,
                    stage: stage,
                    is_active: 1
                };
                this.updateStatistics();
                
                // Refresh messages list
                this.loadMessagesList();
            } else {
                this.showNotification('خطأ في حفظ القالب: ' + data.message, 'error');
            }
        } catch (error) {
            console.error('Error saving custom template:', error);
            this.showNotification('خطأ في الاتصال بالخادم', 'error');
        } finally {
            saveBtn.innerHTML = 'حفظ القالب';
            saveBtn.disabled = false;
        }
    }
    
    async loadMessagesList() {
        const messagesList = document.getElementById('messagesList');
        if (!messagesList) return;
        
        // Show loading state
        messagesList.innerHTML = `
            <div class="text-center text-purple-200 py-8">
                <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                <p>جاري تحميل الرسائل...</p>
            </div>
        `;
        
        try {
            const formData = new FormData();
            formData.append('action', 'get_messages');

            const response = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.displayMessagesList(data.messages);
            } else {
                messagesList.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>خطأ في تحميل الرسائل: ${data.message}</p>
                    </div>
                `;
            }
        } catch (error) {
            console.error('Error loading messages list:', error);
            messagesList.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-wifi"></i>
                    <p>خطأ في الاتصال بالخادم</p>
                </div>
            `;
        }
    }
    
    displayMessagesList(messages) {
        const messagesList = document.getElementById('messagesList');
        if (!messagesList) return;
        
        if (!messages || Object.keys(messages).length === 0) {
            messagesList.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>لا توجد رسائل محفوظة حالياً</p>
                    <p class="text-sm mt-2">ابدأ بإنشاء رسائل جاهزة لمراحل CRM المختلفة</p>
                </div>
            `;
            return;
        }
        
        const stageNames = {
            'initial_contact': 'جمع البيانات',
            'understanding_needs': 'فهم الاحتياجات', 
            'proposal': 'تقديم عرض',
            'followup': 'متابعة العميل',
            'client_acquired': 'اكتساب العميل'
        };
        
        const stageColors = {
            'initial_contact': 'bg-blue-500',
            'understanding_needs': 'bg-green-500',
            'proposal': 'bg-yellow-500', 
            'followup': 'bg-red-500',
            'client_acquired': 'bg-purple-500'
        };
        
        let html = '';
        
        Object.keys(messages).forEach(stage => {
            const message = messages[stage];
            if (!message || !message.message_content) return;
            
            const preview = message.message_content.length > 100 
                ? message.message_content.substring(0, 100) + '...' 
                : message.message_content;
                
            html += `
                <div class="message-item" data-stage="${stage}">
                    <div class="message-header">
                        <div class="flex items-center gap-3">
                            <span class="message-stage-badge ${stageColors[stage]}">
                                ${stageNames[stage]}
                            </span>
                            <h4 class="text-white font-semibold">
                                ${message.template_name || 'رسالة بدون عنوان'}
                            </h4>
                        </div>
                        <div class="message-actions">
                            <button class="action-btn btn-view" onclick="readyMessagesManager.viewMessage('${stage}')">
                                <i class="fas fa-eye"></i>
                                عرض
                            </button>
                            <button class="action-btn btn-edit" onclick="readyMessagesManager.editMessage('${stage}')">
                                <i class="fas fa-edit"></i>
                                تحرير
                            </button>
                            <button class="action-btn btn-copy" onclick="readyMessagesManager.copyMessage('${stage}')">
                                <i class="fas fa-copy"></i>
                                نسخ
                            </button>
                            <button class="action-btn btn-delete" onclick="readyMessagesManager.deleteMessage('${stage}')">
                                <i class="fas fa-trash"></i>
                                حذف
                            </button>
                        </div>
                    </div>
                    <div class="message-content-preview">
                        ${preview}
                    </div>
                    <div class="message-meta">
                        <span>
                            <i class="fas fa-calendar ml-1"></i>
                            ${message.updated_at ? formatDate(message.updated_at) : 'غير محدد'}
                        </span>
                        <span>
                            <i class="fas fa-font ml-1"></i>
                            ${message.message_content.length} حرف
                        </span>
                    </div>
                </div>
            `;
        });
        
        messagesList.innerHTML = html;
    }
    
    viewMessage(stage) {
        const message = this.messages[stage];
        if (!message) return;
        
        const modal = document.createElement('div');
        modal.className = 'modal-overlay';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>عرض الرسالة - ${this.getStageDisplayName(stage)}</h3>
                    <button class="close-btn" onclick="this.parentElement.parentElement.parentElement.remove()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>عنوان الرسالة:</label>
                        <input type="text" value="${message.template_name || ''}" readonly style="background: rgba(255,255,255,0.05); color: rgba(255,255,255,0.8);">
                    </div>
                    <div class="form-group">
                        <label>محتوى الرسالة:</label>
                        <textarea readonly rows="8" style="background: rgba(255,255,255,0.05); color: rgba(255,255,255,0.8); resize: none;">${message.message_content}</textarea>
                    </div>
                    <div class="form-group">
                        <label>معلومات إضافية:</label>
                        <div style="color: rgba(255,255,255,0.6); font-size: 14px;">
                            <p><i class="fas fa-tag ml-1"></i> المرحلة: ${this.getStageDisplayName(stage)}</p>
                            <p><i class="fas fa-font ml-1"></i> عدد الأحرف: ${message.message_content.length}</p>
                            <p><i class="fas fa-calendar ml-1"></i> آخر تحديث: ${message.updated_at ? formatDate(message.updated_at) : 'غير محدد'}</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn-secondary" onclick="this.parentElement.parentElement.parentElement.remove()">إغلاق</button>
                    <button class="btn-primary" onclick="readyMessagesManager.copyMessage('${stage}'); this.parentElement.parentElement.parentElement.remove();">نسخ النص</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.remove();
        });
    }
    
    editMessage(stage) {
        const stageCard = document.querySelector(`[data-stage="${stage}"]`);
        if (stageCard) {
            stageCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            // Highlight the card
            stageCard.style.boxShadow = '0 0 20px rgba(147, 51, 234, 0.6)';
            stageCard.style.borderColor = 'rgba(147, 51, 234, 0.8)';
            
            setTimeout(() => {
                stageCard.style.boxShadow = '';
                stageCard.style.borderColor = '';
            }, 2000);
            
            // Focus on textarea
            const textarea = stageCard.querySelector('.message-content');
            if (textarea) {
                setTimeout(() => textarea.focus(), 500);
            }
        }
    }
    
    copyMessage(stage) {
        const message = this.messages[stage];
        if (!message) return;
        
        copyToClipboard(message.message_content);
    }
    
    async deleteMessage(stage) {
        const message = this.messages[stage];
        if (!message) return;
        
        const confirmed = confirm(`هل أنت متأكد من حذف رسالة "${this.getStageDisplayName(stage)}"؟\n\nهذا الإجراء لا يمكن التراجع عنه.`);
        if (!confirmed) return;
        
        try {
            const formData = new FormData();
            formData.append('action', 'delete_message');
            formData.append('stage', stage);

            const response = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.showNotification('تم حذف الرسالة بنجاح', 'success');
                
                // Remove from local messages object
                delete this.messages[stage];
                
                // Clear the corresponding stage card
                const stageCard = document.querySelector(`[data-stage="${stage}"]`);
                if (stageCard) {
                    const templateNameInput = stageCard.querySelector('.template-name');
                    const messageContentTextarea = stageCard.querySelector('.message-content');
                    
                    if (templateNameInput) templateNameInput.value = '';
                    if (messageContentTextarea) {
                        messageContentTextarea.value = '';
                        this.updateCharacterCount(messageContentTextarea);
                    }
                }
                
                // Refresh the messages list and statistics
                this.loadMessagesList();
                this.updateStatistics();
            } else {
                this.showNotification('خطأ في حذف الرسالة: ' + data.message, 'error');
            }
        } catch (error) {
            console.error('Error deleting message:', error);
            this.showNotification('خطأ في الاتصال بالخادم', 'error');
        }
    }
    
    getStageDisplayName(stage) {
        const stageNames = {
            'initial_contact': 'جمع البيانات',
            'understanding_needs': 'فهم الاحتياجات',
            'proposal': 'تقديم عرض', 
            'followup': 'متابعة العميل',
            'client_acquired': 'اكتساب العميل'
        };
        return stageNames[stage] || stage;
    }
}

// Initialize the Ready Messages Manager when DOM is loaded
let readyMessagesManager;
document.addEventListener('DOMContentLoaded', () => {
    readyMessagesManager = new ReadyMessagesManager();
    animateStageCards();
});

// Utility functions
function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffTime = Math.abs(now - date);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays === 1) {
        return 'أمس';
    } else if (diffDays < 7) {
        return `منذ ${diffDays} أيام`;
    } else {
        return date.toLocaleDateString('ar-SA');
    }
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        // Show copy success notification
        const notification = document.getElementById('notification');
        if (notification) {
            notification.textContent = 'تم نسخ النص بنجاح';
            notification.className = 'notification success show';
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 2000);
        }
    }).catch(err => {
        console.error('Failed to copy text: ', err);
    });
}