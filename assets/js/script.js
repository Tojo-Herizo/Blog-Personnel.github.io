// Fonctions utilitaires JavaScript

class BlogPlatform {
    constructor() {
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.setupFileUploads();
        this.setupTabs();
        this.setupRoleSelection();
    }
    
    setupEventListeners() {
        // Gestion de la déconnexion
        document.querySelectorAll('.logout-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                if (!confirm('Êtes-vous sûr de vouloir vous déconnecter?')) {
                    e.preventDefault();
                }
            });
        });
        
        // Confirmation des suppressions
        document.querySelectorAll('.delete-action').forEach(link => {
            link.addEventListener('click', (e) => {
                if (!confirm('Cette action est irréversible. Continuer?')) {
                    e.preventDefault();
                }
            });
        });
        
        // Validation des formulaires
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', this.validateForm.bind(this));
        });
    }
    
    setupFileUploads() {
        // Afficher le nom du fichier sélectionné
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', function(e) {
                const files = e.target.files;
                const fileNameElement = document.getElementById(e.target.id + '-name') || 
                                       this.nextElementSibling?.querySelector('.file-name');
                
                if (fileNameElement) {
                    if (files.length > 0) {
                        if (files.length === 1) {
                            fileNameElement.textContent = files[0].name;
                        } else {
                            fileNameElement.textContent = `${files.length} fichiers sélectionnés`;
                        }
                    } else {
                        fileNameElement.textContent = 'Aucun fichier sélectionné';
                    }
                }
            });
        });
        
        // Prévisualisation des images
        document.querySelectorAll('input[type="file"][accept*="image"]').forEach(input => {
            input.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file && file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const previewId = input.id + '-preview';
                        let preview = document.getElementById(previewId);
                        
                        if (!preview) {
                            preview = document.createElement('div');
                            preview.id = previewId;
                            preview.className = 'image-preview';
                            input.parentNode.appendChild(preview);
                        }
                        
                        preview.innerHTML = `<img src="${e.target.result}" alt="Prévisualisation">`;
                    };
                    reader.readAsDataURL(file);
                }
            });
        });
    }
    
    setupTabs() {
        document.querySelectorAll('.nav-btn[data-tab]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                if (btn.classList.contains('logout-btn')) return;
                
                e.preventDefault();
                const tabId = btn.getAttribute('data-tab');
                
                // Mettre à jour les boutons actifs
                document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                // Afficher le contenu correspondant
                document.querySelectorAll('.tab-content').forEach(content => {
                    content.classList.remove('active');
                });
                
                const tabContent = document.getElementById(tabId);
                if (tabContent) {
                    tabContent.classList.add('active');
                    
                    // Sauvegarder l'onglet actif dans le localStorage
                    localStorage.setItem('activeTab', tabId);
                }
            });
        });
        
        // Restaurer l'onglet actif
        const savedTab = localStorage.getItem('activeTab');
        if (savedTab) {
            const savedBtn = document.querySelector(`.nav-btn[data-tab="${savedTab}"]`);
            if (savedBtn) {
                savedBtn.click();
            }
        }
    }
    
    setupRoleSelection() {
        const userRole = document.getElementById('user-role');
        const adminRole = document.getElementById('admin-role');
        const roleSelect = document.getElementById('role');
        const registerBtn = document.getElementById('register-btn');
        
        if (userRole && adminRole && roleSelect && registerBtn) {
            userRole.addEventListener('click', () => {
                userRole.classList.add('active');
                adminRole.classList.remove('active');
                roleSelect.value = 'user';
                registerBtn.className = 'btn btn-user';
            });
            
            adminRole.addEventListener('click', () => {
                adminRole.classList.add('active');
                userRole.classList.remove('active');
                roleSelect.value = 'admin';
                registerBtn.className = 'btn btn-admin';
            });
            
            roleSelect.addEventListener('change', (e) => {
                if (e.target.value === 'user') {
                    userRole.click();
                } else {
                    adminRole.click();
                }
            });
        }
    }
    
    validateForm(e) {
        const form = e.target;
        let isValid = true;
        
        // Validation des champs requis
        form.querySelectorAll('[required]').forEach(input => {
            if (!input.value.trim()) {
                this.showError(input, 'Ce champ est requis');
                isValid = false;
            } else {
                this.clearError(input);
            }
        });
        
        // Validation de l'email
        const emailInput = form.querySelector('input[type="email"]');
        if (emailInput && emailInput.value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(emailInput.value)) {
                this.showError(emailInput, 'Adresse email invalide');
                isValid = false;
            }
        }
        
        // Validation du mot de passe
        const passwordInput = form.querySelector('input[type="password"][name="password"]');
        if (passwordInput && passwordInput.value) {
            if (passwordInput.value.length < 6) {
                this.showError(passwordInput, 'Le mot de passe doit contenir au moins 6 caractères');
                isValid = false;
            }
        }
        
        if (!isValid) {
            e.preventDefault();
        }
        
        return isValid;
    }
    
    showError(input, message) {
        const formGroup = input.closest('.form-group');
        if (!formGroup) return;
        
        let errorElement = formGroup.querySelector('.error-message');
        if (!errorElement) {
            errorElement = document.createElement('div');
            errorElement.className = 'error-message';
            formGroup.appendChild(errorElement);
        }
        
        errorElement.textContent = message;
        input.classList.add('error');
    }
    
    clearError(input) {
        const formGroup = input.closest('.form-group');
        if (!formGroup) return;
        
        const errorElement = formGroup.querySelector('.error-message');
        if (errorElement) {
            errorElement.remove();
        }
        
        input.classList.remove('error');
    }
    
    // Fonction pour afficher les notifications
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : (type === 'error' ? 'exclamation-circle' : 'info-circle')}"></i>
            <span>${message}</span>
            <button class="notification-close">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto-suppression après 5 secondes
        setTimeout(() => {
            notification.classList.add('fade-out');
            setTimeout(() => notification.remove(), 300);
        }, 5000);
        
        // Bouton de fermeture
        notification.querySelector('.notification-close').addEventListener('click', () => {
            notification.classList.add('fade-out');
            setTimeout(() => notification.remove(), 300);
        });
    }
    
    // Fonction pour téléverser des fichiers avec progression
    uploadWithProgress(formData, url, onProgress, onComplete) {
        const xhr = new XMLHttpRequest();
        
        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percentComplete = (e.loaded / e.total) * 100;
                onProgress(percentComplete);
            }
        });
        
        xhr.addEventListener('load', () => {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    onComplete(response);
                } catch (e) {
                    onComplete({ success: false, message: 'Erreur de parsing de la réponse' });
                }
            } else {
                onComplete({ success: false, message: 'Erreur HTTP ' + xhr.status });
            }
        });
        
        xhr.addEventListener('error', () => {
            onComplete({ success: false, message: 'Erreur réseau' });
        });
        
        xhr.open('POST', url);
        xhr.send(formData);
    }
    
    // Fonction pour formater la taille des fichiers
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // Fonction pour compter les caractères dans les textareas
    setupCharacterCounters() {
        document.querySelectorAll('textarea[maxlength]').forEach(textarea => {
            const maxLength = parseInt(textarea.getAttribute('maxlength'));
            const counterId = textarea.id + '-counter';
            
            let counter = document.getElementById(counterId);
            if (!counter) {
                counter = document.createElement('div');
                counter.id = counterId;
                counter.className = 'character-counter';
                textarea.parentNode.appendChild(counter);
            }
            
            const updateCounter = () => {
                const currentLength = textarea.value.length;
                counter.textContent = `${currentLength} / ${maxLength} caractères`;
                
                if (currentLength > maxLength * 0.9) {
                    counter.style.color = '#dc3545';
                } else {
                    counter.style.color = '#6c757d';
                }
            };
            
            textarea.addEventListener('input', updateCounter);
            updateCounter(); // Initialiser
        });
    }
}

// Initialiser l'application quand le DOM est chargé
document.addEventListener('DOMContentLoaded', () => {
    window.blogPlatform = new BlogPlatform();
});

// Fonctions globales
function confirmAction(message) {
    return confirm(message || 'Êtes-vous sûr de vouloir effectuer cette action?');
}

function toggleElement(id) {
    const element = document.getElementById(id);
    if (element) {
        element.classList.toggle('hidden');
    }
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        if (window.blogPlatform) {
            window.blogPlatform.showNotification('Copié dans le presse-papier!', 'success');
        }
    }).catch(err => {
        console.error('Erreur de copie: ', err);
    });
}

// Styles supplémentaires pour les notifications
const notificationStyles = `
    .notification {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        color: white;
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 1000;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideIn 0.3s ease;
        max-width: 400px;
    }
    
    .notification-success {
        background-color: #28a745;
    }
    
    .notification-error {
        background-color: #dc3545;
    }
    
    .notification-info {
        background-color: #17a2b8;
    }
    
    .notification-close {
        background: none;
        border: none;
        color: white;
        font-size: 20px;
        cursor: pointer;
        margin-left: auto;
        padding: 0;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .fade-out {
        animation: fadeOut 0.3s ease forwards;
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes fadeOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .error-message {
        color: #dc3545;
        font-size: 0.875rem;
        margin-top: 5px;
    }
    
    .error {
        border-color: #dc3545 !important;
    }
    
    .character-counter {
        font-size: 0.875rem;
        color: #6c757d;
        text-align: right;
        margin-top: 5px;
    }
    
    .image-preview {
        margin-top: 10px;
    }
    
    .image-preview img {
        max-width: 200px;
        max-height: 200px;
        border-radius: 8px;
        border: 1px solid #ddd;
    }
`;

// Ajouter les styles de notification
const styleSheet = document.createElement('style');
styleSheet.textContent = notificationStyles;
document.head.appendChild(styleSheet);