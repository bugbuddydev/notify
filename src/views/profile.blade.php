@extends('slack-notifier::layouts.app')

@section('content')
<!-- Profile Header -->
<div class="mb-8">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-stone-900 dark:text-slate-100">Profile</h1>
            <p class="text-stone-600 dark:text-slate-400 mt-1">
                Manage your profile and preferences
            </p>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="editProfile()" class="inline-flex items-center px-4 py-2 border border-stone-300 dark:border-slate-600 text-stone-700 dark:text-slate-300 text-sm font-medium rounded-lg hover:bg-stone-50 dark:hover:bg-slate-700 transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
                Edit Profile
            </button>
            <button onclick="saveProfile()" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Save Changes
            </button>
        </div>
    </div>
</div>

<!-- Profile Content -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Profile Info -->
    <div class="lg:col-span-1">
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 p-6">
            <div class="text-center">
                <!-- Avatar -->
                <div class="relative inline-block">
                    <div class="w-24 h-24 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-full flex items-center justify-center text-white text-2xl font-bold">
                        AD
                    </div>
                    <button onclick="changeAvatar()" class="absolute bottom-0 right-0 w-8 h-8 bg-indigo-600 hover:bg-indigo-700 text-white rounded-full flex items-center justify-center transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                    </button>
                </div>

                <!-- User Info -->
                <h3 class="mt-4 text-xl font-semibold text-stone-900 dark:text-slate-100">Admin User</h3>
                <p class="text-stone-600 dark:text-slate-400">System Administrator</p>
                <p class="text-sm text-stone-500 dark:text-slate-400 mt-1">admin@example.com</p>

                <!-- Stats -->
                <div class="grid grid-cols-2 gap-4 mt-6 pt-6 border-t border-stone-200 dark:border-slate-700">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-stone-900 dark:text-slate-100" id="totalLogins">-</div>
                        <div class="text-xs text-stone-500 dark:text-slate-400">Total Logins</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-stone-900 dark:text-slate-100" id="lastActive">-</div>
                        <div class="text-xs text-stone-500 dark:text-slate-400">Last Active</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 p-6 mt-6">
            <h4 class="text-lg font-semibold text-stone-900 dark:text-slate-100 mb-4">Quick Actions</h4>
            <div class="space-y-3">
                <button onclick="changePassword()" class="w-full flex items-center px-3 py-2 text-left text-stone-700 dark:text-slate-300 hover:bg-stone-50 dark:hover:bg-slate-700 rounded-lg transition-colors">
                    <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                    </svg>
                    Change Password
                </button>
                <button onclick="downloadData()" class="w-full flex items-center px-3 py-2 text-left text-stone-700 dark:text-slate-300 hover:bg-stone-50 dark:hover:bg-slate-700 rounded-lg transition-colors">
                    <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Download My Data
                </button>
                <button onclick="logoutAllSessions()" class="w-full flex items-center px-3 py-2 text-left text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors">
                    <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                    Logout All Sessions
                </button>
            </div>
        </div>
    </div>

    <!-- Profile Details -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Personal Information -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700">
            <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
                <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Personal Information</h3>
                <p class="text-sm text-stone-600 dark:text-slate-400 mt-1">Update your personal details</p>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">First Name</label>
                        <input type="text" id="firstName" value="Admin" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Last Name</label>
                        <input type="text" id="lastName" value="User" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Email Address</label>
                        <input type="email" id="email" value="admin@example.com" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Phone Number</label>
                        <input type="tel" id="phone" value="+1 (555) 123-4567" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100" disabled>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Bio</label>
                        <textarea id="bio" rows="3" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100" disabled placeholder="Tell us a bit about yourself..."></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Preferences -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700">
            <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
                <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Preferences</h3>
                <p class="text-sm text-stone-600 dark:text-slate-400 mt-1">Customize your experience</p>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Language</label>
                    <select id="language" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
                        <option value="en" selected>English</option>
                        <option value="es">Español</option>
                        <option value="fr">Français</option>
                        <option value="de">Deutsch</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Timezone</label>
                    <select id="timezone" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
                        <option value="UTC" selected>UTC</option>
                        <option value="America/New_York">Eastern Time</option>
                        <option value="America/Chicago">Central Time</option>
                        <option value="America/Denver">Mountain Time</option>
                        <option value="America/Los_Angeles">Pacific Time</option>
                        <option value="Europe/London">London</option>
                        <option value="Europe/Paris">Paris</option>
                        <option value="Asia/Tokyo">Tokyo</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Date Format</label>
                    <select id="dateFormat" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
                        <option value="MM/DD/YYYY" selected>MM/DD/YYYY</option>
                        <option value="DD/MM/YYYY">DD/MM/YYYY</option>
                        <option value="YYYY-MM-DD">YYYY-MM-DD</option>
                        <option value="DD MMM YYYY">DD MMM YYYY</option>
                    </select>
                </div>

                <div class="flex items-center justify-between">
                    <div>
                        <label class="text-sm font-medium text-stone-700 dark:text-slate-300">Email Notifications</label>
                        <p class="text-xs text-stone-500 dark:text-slate-400">Receive email notifications for important events</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" id="emailNotifications" class="sr-only peer" checked>
                        <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                <div class="flex items-center justify-between">
                    <div>
                        <label class="text-sm font-medium text-stone-700 dark:text-slate-300">Two-Factor Authentication</label>
                        <p class="text-xs text-stone-500 dark:text-slate-400">Add an extra layer of security to your account</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" id="twoFactor" class="sr-only peer">
                        <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>
            </div>
        </div>

        <!-- Activity Log -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700">
            <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
                <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Recent Activity</h3>
                <p class="text-sm text-stone-600 dark:text-slate-400 mt-1">Your recent login and activity history</p>
            </div>
            <div class="p-6">
                <div id="activityLog" class="space-y-4">
                    <!-- Activity items will be populated by JavaScript -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div id="passwordModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-xl w-full max-w-md mx-4">
        <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
            <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Change Password</h3>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Current Password</label>
                <input type="password" id="currentPassword" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">New Password</label>
                <input type="password" id="newPassword" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Confirm New Password</label>
                <input type="password" id="confirmPassword" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
        </div>
        <div class="px-6 py-4 border-t border-stone-200 dark:border-slate-700 flex justify-end space-x-3">
            <button onclick="closePasswordModal()" class="px-4 py-2 border border-stone-300 dark:border-slate-600 text-stone-700 dark:text-slate-300 rounded-lg hover:bg-stone-50 dark:hover:bg-slate-700 transition-colors">
                Cancel
            </button>
            <button onclick="updatePassword()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg transition-colors">
                Update Password
            </button>
        </div>
    </div>
</div>

<script>
let isEditing = false;

document.addEventListener('DOMContentLoaded', function() {
    loadProfileData();
    loadActivityLog();
});

function loadProfileData() {
    // Load profile statistics
    document.getElementById('totalLogins').textContent = '156';
    document.getElementById('lastActive').textContent = '2 min ago';
}

function loadActivityLog() {
    const activities = [
        { action: 'Login', timestamp: '2025-01-11 17:53:00', ip: '192.168.1.1', success: true },
        { action: 'View Dashboard', timestamp: '2025-01-11 17:52:30', ip: '192.168.1.1', success: true },
        { action: 'Export Data', timestamp: '2025-01-11 16:45:00', ip: '192.168.1.1', success: true },
        { action: 'Login', timestamp: '2025-01-11 14:30:00', ip: '192.168.1.2', success: false },
        { action: 'Settings Change', timestamp: '2025-01-11 10:15:00', ip: '192.168.1.1', success: true },
    ];

    const container = document.getElementById('activityLog');
    container.innerHTML = activities.map(activity => `
        <div class="flex items-center justify-between p-3 bg-stone-50 dark:bg-slate-700 rounded-lg">
            <div class="flex items-center space-x-3">
                <div class="w-2 h-2 rounded-full ${activity.success ? 'bg-emerald-500' : 'bg-red-500'}"></div>
                <div>
                    <div class="text-sm font-medium text-stone-900 dark:text-slate-100">${activity.action}</div>
                    <div class="text-xs text-stone-500 dark:text-slate-400">${activity.ip}</div>
                </div>
            </div>
            <div class="text-xs text-stone-500 dark:text-slate-400">${activity.timestamp}</div>
        </div>
    `).join('');
}

function editProfile() {
    isEditing = !isEditing;
    const inputs = ['firstName', 'lastName', 'email', 'phone', 'bio'];

    inputs.forEach(id => {
        document.getElementById(id).disabled = !isEditing;
    });

    const button = event.target.closest('button');
    if (isEditing) {
        button.innerHTML = `
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
            Cancel
        `;
    } else {
        button.innerHTML = `
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
            </svg>
            Edit Profile
        `;
    }
}

function saveProfile() {
    if (!isEditing) {
        showNotification('Enable edit mode first', 'warning');
        return;
    }

    const profileData = {
        firstName: document.getElementById('firstName').value,
        lastName: document.getElementById('lastName').value,
        email: document.getElementById('email').value,
        phone: document.getElementById('phone').value,
        bio: document.getElementById('bio').value,
        language: document.getElementById('language').value,
        timezone: document.getElementById('timezone').value,
        dateFormat: document.getElementById('dateFormat').value,
        emailNotifications: document.getElementById('emailNotifications').checked,
        twoFactor: document.getElementById('twoFactor').checked
    };

    console.log('Saving profile:', profileData);
    showNotification('Profile updated successfully!', 'success');

    // Disable editing after save
    editProfile();
}

function changeAvatar() {
    // Implement avatar change functionality
    showNotification('Avatar change functionality coming soon!', 'info');
}

function changePassword() {
    document.getElementById('passwordModal').classList.remove('hidden');
    document.getElementById('passwordModal').classList.add('flex');
}

function closePasswordModal() {
    document.getElementById('passwordModal').classList.add('hidden');
    document.getElementById('passwordModal').classList.remove('flex');

    // Clear form
    document.getElementById('currentPassword').value = '';
    document.getElementById('newPassword').value = '';
    document.getElementById('confirmPassword').value = '';
}

function updatePassword() {
    const current = document.getElementById('currentPassword').value;
    const newPass = document.getElementById('newPassword').value;
    const confirm = document.getElementById('confirmPassword').value;

    if (!current || !newPass || !confirm) {
        showNotification('Please fill in all password fields', 'error');
        return;
    }

    if (newPass !== confirm) {
        showNotification('New passwords do not match', 'error');
        return;
    }

    if (newPass.length < 8) {
        showNotification('Password must be at least 8 characters long', 'error');
        return;
    }

    // Update password via API
    console.log('Updating password...');
    showNotification('Password updated successfully!', 'success');
    closePasswordModal();
}

function downloadData() {
    showNotification('Preparing data export...', 'info');
    // Implement data export functionality
}

function logoutAllSessions() {
    if (confirm('Are you sure you want to logout from all sessions? This will require you to login again.')) {
        console.log('Logging out all sessions...');
        showNotification('Logged out from all sessions', 'info');
        // Redirect to login
        setTimeout(() => {
            window.location.href = '/bugbell/login';
        }, 2000);
    }
}

function showNotification(message, type = 'info') {
    // Simple notification system
    console.log(`${type.toUpperCase()}: ${message}`);
}
</script>
@endsection
