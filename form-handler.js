/**
 * Contact Form Handler
 * Handles form validation, submission, and response
 */

document.addEventListener('DOMContentLoaded', function() {
    const contactForm = document.getElementById('contactForm');
    
    if (!contactForm) return;
    // If the page was opened from the file system (file://), show a helpful error
    if (window.location.protocol === 'file:') {
        const responseElement = document.getElementById('response');
        if (responseElement) {
            responseElement.className = 'response-message error';
            responseElement.innerHTML = '<strong>Error!</strong> Page opened via file://. Start your local server (e.g. XAMPP) and open this page via http://localhost/technova/ so the form can submit.';
            responseElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
    
    // Form submission
    contactForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Clear previous errors and messages
        clearErrors();
        clearResponse();
        
        // Validate form
        if (!validateForm()) {
            return;
        }
        
        // Submit form via AJAX
        submitForm();
    });
    
    // Real-time validation on blur
    const inputs = contactForm.querySelectorAll('input, textarea, select');
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            validateField(this);
        });
        
        input.addEventListener('focus', function() {
            // Clear error styling on focus
            this.classList.remove('error');
            const errorElement = document.getElementById(this.id + 'Error');
            if (errorElement) {
                errorElement.classList.remove('show');
            }
        });
    });
});

/**
 * Validate entire form
 */
function validateForm() {
    const form = document.getElementById('contactForm');
    let isValid = true;
    
    // Validate name
    const name = document.getElementById('name');
    if (!name.value.trim()) {
        showError('name', 'Name is required');
        isValid = false;
    } else if (name.value.trim().length < 2) {
        showError('name', 'Name must be at least 2 characters');
        isValid = false;
    }
    
    // Validate email
    const email = document.getElementById('email');
    if (!email.value.trim()) {
        showError('email', 'Email is required');
        isValid = false;
    } else if (!isValidEmail(email.value.trim())) {
        showError('email', 'Please enter a valid email address');
        isValid = false;
    }
    
    // Validate phone (optional but if provided, validate format)
    const phone = document.getElementById('phone');
    if (phone.value.trim() && !isValidPhone(phone.value.trim())) {
        showError('phone', 'Please enter a valid phone number');
        isValid = false;
    }
    
    // Validate subject
    const subject = document.getElementById('subject');
    if (!subject.value.trim()) {
        showError('subject', 'Subject is required');
        isValid = false;
    } else if (subject.value.trim().length < 3) {
        showError('subject', 'Subject must be at least 3 characters');
        isValid = false;
    }
    
    // Validate message
    const message = document.getElementById('message');
    if (!message.value.trim()) {
        showError('message', 'Message is required');
        isValid = false;
    } else if (message.value.trim().length < 10) {
        showError('message', 'Message must be at least 10 characters');
        isValid = false;
    } else if (message.value.trim().length > 5000) {
        showError('message', 'Message must not exceed 5000 characters');
        isValid = false;
    }
    
    // Validate terms checkbox
    const terms = document.getElementById('terms');
    if (!terms.checked) {
        showError('terms', 'You must agree to the privacy policy');
        isValid = false;
    }
    
    return isValid;
}

/**
 * Validate single field
 */
function validateField(field) {
    let isValid = true;
    let errorMessage = '';
    
    switch(field.id) {
        case 'name':
            if (!field.value.trim()) {
                errorMessage = 'Name is required';
                isValid = false;
            } else if (field.value.trim().length < 2) {
                errorMessage = 'Name must be at least 2 characters';
                isValid = false;
            }
            break;
            
        case 'email':
            if (!field.value.trim()) {
                errorMessage = 'Email is required';
                isValid = false;
            } else if (!isValidEmail(field.value.trim())) {
                errorMessage = 'Please enter a valid email address';
                isValid = false;
            }
            break;
            
        case 'phone':
            if (field.value.trim() && !isValidPhone(field.value.trim())) {
                errorMessage = 'Please enter a valid phone number';
                isValid = false;
            }
            break;
            
        case 'subject':
            if (!field.value.trim()) {
                errorMessage = 'Subject is required';
                isValid = false;
            } else if (field.value.trim().length < 3) {
                errorMessage = 'Subject must be at least 3 characters';
                isValid = false;
            }
            break;
            
        case 'message':
            if (!field.value.trim()) {
                errorMessage = 'Message is required';
                isValid = false;
            } else if (field.value.trim().length < 10) {
                errorMessage = 'Message must be at least 10 characters';
                isValid = false;
            } else if (field.value.trim().length > 5000) {
                errorMessage = 'Message must not exceed 5000 characters';
                isValid = false;
            }
            break;
    }
    
    if (!isValid) {
        showError(field.id, errorMessage);
        field.classList.add('error');
    } else {
        const errorElement = document.getElementById(field.id + 'Error');
        if (errorElement) {
            errorElement.classList.remove('show');
            field.classList.remove('error');
        }
    }
    
    return isValid;
}

/**
 * Show error message for a field
 */
function showError(fieldId, message) {
    const errorElement = document.getElementById(fieldId + 'Error');
    const inputElement = document.getElementById(fieldId);
    
    if (errorElement) {
        errorElement.textContent = message;
        errorElement.classList.add('show');
    }
    
    if (inputElement && inputElement.type !== 'checkbox') {
        inputElement.classList.add('error');
    }
}

/**
 * Clear all error messages
 */
function clearErrors() {
    const errorElements = document.querySelectorAll('.error-message');
    errorElements.forEach(error => {
        error.classList.remove('show');
        error.textContent = '';
    });
    
    const errorInputs = document.querySelectorAll('.contact-form input.error, .contact-form textarea.error, .contact-form select.error');
    errorInputs.forEach(input => {
        input.classList.remove('error');
    });
}

/**
 * Clear response message
 */
function clearResponse() {
    const responseElement = document.getElementById('response');
    responseElement.className = 'response-message';
    responseElement.textContent = '';
}

/**
 * Validate email format
 */
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

/**
 * Validate phone number format
 */
function isValidPhone(phone) {
    // Allow various phone formats
    const phoneRegex = /^[\d\s\+\-\(\)]{7,}$/;
    return phoneRegex.test(phone);
}

/**
 * Get the correct form handler URL
 * Works with different deployment paths
 */
function getFormHandlerUrl() {
    // Get current page URL
    const currentUrl = window.location.pathname;
    
    // Method 1: Try absolute path from root
    if (currentUrl.includes('/technova/')) {
        return '/technova/contact.php';
    }
    
    // Method 2: Relative path to same directory
    if (currentUrl.endsWith('.html') || currentUrl.endsWith('/')) {
        return 'contact.php';
    }
    
    // Method 3: Use window location
    const baseUrl = window.location.protocol + '//' + window.location.host;
    const pathArray = window.location.pathname.split('/');
    const projectFolder = pathArray[1] || 'technova';
    return baseUrl + '/' + projectFolder + '/contact.php';
}

/**
 * Submit form via AJAX
 */
function submitForm() {
    const form = document.getElementById('contactForm');
    const submitButton = document.getElementById('submitBtn');
    const loading = document.getElementById('loading');
    const responseElement = document.getElementById('response');
    
    // Show loading state
    loading.classList.add('show');
    submitButton.disabled = true;
    
    // Prepare form data
    const formData = new FormData(form);
    
    // Get correct form handler URL
    const formHandlerUrl = getFormHandlerUrl();
    
    console.log('Form submission to:', formHandlerUrl);
    
    // Send AJAX request
    fetch(formHandlerUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('HTTP error, status = ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        // Hide loading state
        loading.classList.remove('show');
        submitButton.disabled = false;
        
        if (data.success) {
            // Show success message
            responseElement.className = 'response-message success';
            responseElement.innerHTML = '<strong>Success!</strong> ' + data.message;
            
            // Reset form
            form.reset();
            clearErrors();
            
            // Scroll to response message
            responseElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            // Auto-hide success message after 5 seconds
            setTimeout(() => {
                responseElement.className = 'response-message';
                responseElement.textContent = '';
            }, 5000);
        } else {
            // Show error message
            responseElement.className = 'response-message error';
            responseElement.innerHTML = '<strong>Error!</strong> ' + (data.message || 'An error occurred. Please try again.');
            
            // Show field-specific errors if present
            if (data.errors && typeof data.errors === 'object') {
                Object.keys(data.errors).forEach(field => {
                    showError(field, data.errors[field]);
                });
            }
            
            // Scroll to response message
            responseElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    })
    .catch(error => {
        // Hide loading state
        loading.classList.remove('show');
        submitButton.disabled = false;

        // Log full error for debugging
        console.error('Form submission error:', error);

        // If page is opened from file://, give a clear next step
        if (window.location.protocol === 'file:') {
            responseElement.className = 'response-message error';
            responseElement.innerHTML = '<strong>Error!</strong> The page is opened from your file system (file://). Start a local web server (XAMPP) and open the page via <code>http://localhost/technova/</code> so the form can reach the server.';
            responseElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        // Try one fallback (absolute path on same host) when fetch fails due to a path issue
        try {
            const fallbackUrl = window.location.protocol + '//' + window.location.host + '/technova/contact.php';
            console.warn('Attempting fallback POST to:', fallbackUrl);
            fetch(fallbackUrl, { method: 'POST', body: formData })
            .then(resp => {
                if (!resp.ok) throw new Error('Fallback HTTP error ' + resp.status);
                return resp.json();
            })
            .then(d => {
                if (d.success) {
                    responseElement.className = 'response-message success';
                    responseElement.innerHTML = '<strong>Success!</strong> ' + d.message;
                    form.reset();
                    clearErrors();
                    setTimeout(() => { responseElement.className = 'response-message'; responseElement.textContent = ''; }, 5000);
                } else {
                    responseElement.className = 'response-message error';
                    responseElement.innerHTML = '<strong>Error!</strong> ' + (d.message || 'Server responded with an error.');
                }
                responseElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            })
            .catch(err2 => {
                console.error('Fallback attempt failed:', err2);
                responseElement.className = 'response-message error';
                responseElement.innerHTML = '<strong>Error!</strong> Could not reach the server. Check your connection and ensure you open the page via http://localhost/technova/.';
                responseElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        } catch (e) {
            responseElement.className = 'response-message error';
            responseElement.innerHTML = '<strong>Error!</strong> Could not reach the server. Please check your connection and try again.';
            responseElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
}
