<div class="max-w-4xl mx-auto py-12 px-4">
    <div class="card bg-base-100 shadow-2xl border border-base-200 overflow-hidden">
        <div class="bg-primary p-8 text-primary-content">
            <h2 class="text-3xl font-black tracking-tight">Archive Access & Policies</h2>
            <p class="opacity-80">Please review and accept our research protocols to proceed.</p>
        </div>
        
        <div class="card-body p-8 md:p-12">
            <?php if (!empty($_GET['required'])): ?>
                <div class="alert alert-warning mb-6 text-sm">
                    Policy updates require your acknowledgement before you continue.
                </div>
            <?php endif; ?>
            <div class="policies-content mb-10">
                <?= $settings['archive_policies_html'] ?? '<p>Policies are being updated. Please check back later.</p>' ?>
            </div>
            <style>
                .policies-content h1,.policies-content h2,.policies-content h3,.policies-content h4 { font-weight:700; margin-top:1.25em; margin-bottom:.5em; }
                .policies-content h2 { font-size:1.35rem; }
                .policies-content h3 { font-size:1.15rem; }
                .policies-content p  { margin-bottom:.85em; line-height:1.7; }
                .policies-content ul,.policies-content ol { padding-left:1.5rem; margin-bottom:.85em; }
                .policies-content ul { list-style-type:disc; }
                .policies-content ol { list-style-type:decimal; }
                .policies-content li { margin-bottom:.35em; line-height:1.6; }
                .policies-content strong { font-weight:700; }
                .policies-content em { font-style:italic; }
                .policies-content a  { color: oklch(var(--p)); text-decoration:underline; }
            </style>

            <div class="divider"></div>

            <form action="/policies/accept" method="POST">
                <?= Auth::csrfField() ?>
                <div class="flex flex-col md:flex-row justify-between items-center gap-6 mt-6">
                    <div class="flex items-center gap-3">
                        <input type="checkbox" id="accept-policies" class="checkbox checkbox-primary" />
                        <label for="accept-policies" class="text-sm font-bold cursor-pointer select-none">
                            I have read and agree to the archive research policies.
                        </label>
                    </div>
                    
                    <div class="flex gap-4">
                        <a href="/" class="btn btn-ghost">Cancel</a>
                        <button id="continue-btn" 
                                type="submit" 
                                class="btn btn-primary px-8 btn-disabled" 
                                disabled>
                            Accept & Continue
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                        </button>
                    </div>
                </div>
            </form>

            <script>
                document.getElementById('accept-policies').addEventListener('change', function() {
                    const btn = document.getElementById('continue-btn');
                    btn.disabled = !this.checked;
                    if (this.checked) {
                        btn.classList.remove('btn-disabled');
                    } else {
                        btn.classList.add('btn-disabled');
                    }
                });
            </script>
        </div>
    </div>
</div>
