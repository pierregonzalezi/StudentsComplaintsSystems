<!-- includes/auth_modal.php -->
<div id="auth-modal" class="modal-backdrop">
    <div class="modal-content max-w-sm rounded-[32px] soft-shadow border border-slate-100/50">
        <div class="modal-close" onclick="closeAuthModal()">
            <i class="fa-solid fa-xmark"></i>
        </div>
        
        <div class="p-8">
            <div class="text-center mb-8">
                <div class="w-12 h-12 bg-indigo-600 rounded-2xl flex items-center justify-center text-white mx-auto mb-4 shadow-lg shadow-indigo-100">
                    <i class="fa-solid fa-bolt-lightning text-xl"></i>
                </div>
                <h3 class="font-heading font-black text-2xl text-slate-900">INES Voice Gateway</h3>
                <p class="text-slate-500 text-xs mt-1.5 leading-relaxed font-medium">Select your portal to log in securely with your credentials.</p>
            </div>

            <div class="space-y-4">
                <!-- Student Portal Button -->
                <a href="/complaintSystem/auth/login.php?portal=student" 
                   class="w-full bg-[#F5921E] hover:bg-[#d97b16] text-white font-bold py-4 px-6 rounded-2xl flex justify-center items-center gap-3 text-xs shadow-md transition-all hover:-translate-y-0.5">
                    <i class="fa-solid fa-graduation-cap text-base"></i>
                    <span>Student Portal Sign-In</span>
                </a>

                <!-- Staff Portal Button -->
                <a href="/complaintSystem/auth/login.php?portal=staff" 
                   class="w-full bg-[#4558A7] hover:bg-[#344485] text-white font-bold py-4 px-6 rounded-2xl flex justify-center items-center gap-3 text-xs shadow-md transition-all hover:-translate-y-0.5">
                    <i class="fa-solid fa-user-tie text-base"></i>
                    <span>Staff & HOD Portal Sign-In</span>
                </a>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 text-center">
                <p class="text-[9px] text-slate-400 font-bold uppercase tracking-widest leading-relaxed">
                    Choose portal • Standard password authentication
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function openAuthModal(type = 'login') {
    const modal = document.getElementById('auth-modal');
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeAuthModal() {
    const modal = document.getElementById('auth-modal');
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}
</script>
