// Login page JavaScript
function selectRole(role) {
    // Update hidden input
    document.getElementById('selectedRole').value = role;
    
    // Update UI
    const roleCards = document.querySelectorAll('.role-card');
    roleCards.forEach(card => {
        card.classList.remove('selected', 'border-indigo-500');
        card.classList.add('border-gray-200');
    });
    
    const selectedCard = event.currentTarget;
    selectedCard.classList.add('selected', 'border-indigo-500');
    selectedCard.classList.remove('border-gray-200');
    
    // Update button text
    const roleText = role.charAt(0).toUpperCase() + role.slice(1);
    document.getElementById('selectedRoleText').innerText = roleText;
    
    // Auto-fill ONLY for admin role
    const usernameField = document.getElementById('username');
    const passwordField = document.getElementById('password');
    
    if(role === 'admin') {
        usernameField.value = 'admin';
        passwordField.value = 'admin123';
    } else {
        // Clear fields for teacher and student (they need to enter their own credentials)
        usernameField.value = '';
        passwordField.value = '';
        // Add placeholder hint
        usernameField.placeholder = 'Enter your username (provided by admin)';
        passwordField.placeholder = 'Enter your password';
    }
}

// If no role selected initially, remove required attribute temporarily
document.addEventListener('DOMContentLoaded', function() {
    const selectedRole = document.getElementById('selectedRole').value;
    if(!selectedRole) {
        const roleInput = document.getElementById('selectedRole');
        roleInput.removeAttribute('required');
        
        // Add required back when role is selected
        const roleCards = document.querySelectorAll('.role-card');
        roleCards.forEach(card => {
            card.addEventListener('click', function() {
                roleInput.setAttribute('required', 'required');
            });
        });
    }
    
    // Check for logout success message
    const urlParams = new URLSearchParams(window.location.search);
    if(urlParams.get('logout') === 'success') {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-4';
        errorDiv.innerHTML = '<div class="flex items-center"><i class="fas fa-check-circle mr-2"></i><span>You have been logged out successfully!</span></div>';
        const form = document.getElementById('loginForm');
        if(form && form.parentNode) {
            form.parentNode.insertBefore(errorDiv, form);
        }
    }
});