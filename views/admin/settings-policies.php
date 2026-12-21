<?php
// Archive Policies Settings Page
?>
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>

<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>
    <div class="flex-1 space-y-6 min-w-0">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success shadow-sm mb-6">
                <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>Policies updated successfully.</span>
            </div>
        <?php endif; ?>

        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h2 class="card-title text-2xl mb-2">Archive Policies</h2>
                <p class="text-sm opacity-60 mb-6">Edit the content shown to researchers on the Policies page before they register.</p>
                
                <form action="/admin/settings-policies" method="POST" id="policies-form">
                    <?= Auth::csrfField() ?>
                    
                    <div class="form-control mb-6">
                        <label class="label"><span class="label-text font-bold">Policy Version</span></label>
                        <input type="number" name="policy_version" value="<?= htmlspecialchars($settings['policy_version'] ?? '1') ?>" min="1" class="input input-bordered w-full max-w-xs" />
                        <label class="label"><span class="label-text-alt opacity-50">Increment this when you want all researchers to re-accept the policies.</span></label>
                    </div>

                    <div class="form-control">
                        <label class="label"><span class="label-text font-bold">Policy Content</span></label>
                        <!-- Hidden textarea that gets submitted -->
                        <textarea name="archive_policies_html" id="archive_policies_html" class="hidden"><?= htmlspecialchars($settings['archive_policies_html'] ?? '') ?></textarea>
                        <!-- Quill editor container -->
                        <div id="quill-editor" class="bg-white rounded-b-xl" style="min-height:400px; color: black;"></div>
                    </div>

                    <div class="card-actions justify-end mt-8">
                        <button type="submit" class="btn btn-primary">Save Policies</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var textarea = document.getElementById('archive_policies_html');
        var quill = new Quill('#quill-editor', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ header: [2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['link'],
                    ['clean']
                ]
            }
        });

        // Load existing content
        var html = textarea.value;
        if (html) {
            quill.clipboard.dangerouslyPasteHTML(html);
        }

        // Sync Quill → hidden textarea before form submits
        var form = document.getElementById('policies-form');
        form.addEventListener('submit', function() {
            var html = quill.root.innerHTML;
            // Quill puts <p><br></p> for empty lines — normalise to empty string
            if (html === '<p><br></p>') html = '';
            textarea.value = html;
        });
    });
</script>
