<?php
// Shared accession form fields — included in both create and edit modals.
// Variables set by the modal context, default to empty for create.
$_af = [];
?>
<div class="grid grid-cols-2 gap-3">
  <!-- Auto-provisioning options (create modal only — hidden in edit via JS) -->
  <div class="col-span-2 bg-base-200 rounded-lg p-3 mb-1 auto-provision-options">
    <p class="text-xs font-semibold uppercase tracking-widest text-base-content/60 mb-2">Auto-Provisioning</p>
    <div class="flex flex-col gap-2">
      <label class="flex items-start gap-2 cursor-pointer">
        <input type="checkbox" name="auto_create_finding_aid" value="1" checked class="checkbox checkbox-sm mt-0.5">
        <span class="text-sm">
          <span class="font-medium">Create a draft Finding Aid</span>
          <span class="block text-xs text-base-content/60">Copies the title &amp; accession number into a new draft collection record. Skip if linking to an existing Finding Aid below.</span>
        </span>
      </label>
      <label class="flex items-start gap-2 cursor-pointer">
        <input type="checkbox" name="auto_create_series" value="1" class="checkbox checkbox-sm mt-0.5">
        <span class="text-sm">
          <span class="font-medium">Add a first Series stub</span>
          <span class="block text-xs text-base-content/60">Creates a "Series I" component inside the new Finding Aid so description can begin immediately.</span>
        </span>
      </label>
    </div>
  </div>

  <div class="form-control">
    <label class="label"><span class="label-text">Accession Number <span class="text-error">*</span></span></label>
    <input type="text" name="accession_number" value="" required placeholder="e.g. 2026-001" class="input input-bordered input-sm">
  </div>
  <div class="form-control">
    <label class="label"><span class="label-text">Acquisition Type</span></label>
    <select name="acquisition_type" class="select select-bordered select-sm">
      <option value="gift">Gift</option>
      <option value="purchase">Purchase</option>
      <option value="transfer">Transfer</option>
      <option value="deposit">Deposit</option>
      <option value="bequest">Bequest</option>
      <option value="other">Other</option>
    </select>
  </div>
  <div class="form-control col-span-2">
    <label class="label"><span class="label-text">Title <span class="text-error">*</span></span></label>
    <input type="text" name="title" value="" required placeholder="Descriptive title for this accession" class="input input-bordered input-sm">
  </div>
  <div class="form-control">
    <label class="label"><span class="label-text">Acquisition Date</span></label>
    <input type="date" name="acquisition_date" value="" class="input input-bordered input-sm">
  </div>
  <div class="form-control">
    <label class="label"><span class="label-text">Date Range of Materials</span></label>
    <input type="text" name="date_range" value="" placeholder="e.g. 1920–1985" class="input input-bordered input-sm">
  </div>
  <div class="form-control">
    <label class="label"><span class="label-text">Source / Donor Name</span></label>
    <input type="text" name="source_name" value="" placeholder="Donor, seller, or institution" class="input input-bordered input-sm">
  </div>
  <div class="form-control">
    <label class="label"><span class="label-text">Source Contact</span></label>
    <input type="text" name="source_contact" value="" placeholder="Email, phone, or address" class="input input-bordered input-sm">
  </div>
  <div class="form-control col-span-2">
    <label class="label"><span class="label-text">Description</span></label>
    <textarea name="description" rows="2" placeholder="Brief description of the materials" class="textarea textarea-bordered textarea-sm"></textarea>
  </div>
  <div class="form-control">
    <label class="label"><span class="label-text">Extent</span></label>
    <input type="text" name="extent" value="" placeholder="e.g. 3 linear feet, 2 boxes" class="input input-bordered input-sm">
  </div>
  <div class="form-control">
    <label class="label"><span class="label-text">Processing Status</span></label>
    <select name="processing_status" class="select select-bordered select-sm">
      <option value="unprocessed">Unprocessed</option>
      <option value="in_progress">In Progress</option>
      <option value="processed">Processed</option>
      <option value="closed">Closed</option>
    </select>
  </div>
  <div class="form-control col-span-2">
    <label class="label"><span class="label-text">Access Restrictions</span></label>
    <input type="text" name="access_restrictions" value="" placeholder="Any restrictions on access" class="input input-bordered input-sm">
  </div>
  <div class="form-control col-span-2">
    <label class="label"><span class="label-text">Processing Notes</span></label>
    <textarea name="processing_notes" rows="2" placeholder="Internal notes for processing staff" class="textarea textarea-bordered textarea-sm"></textarea>
  </div>
  <div class="form-control col-span-2">
    <label class="label"><span class="label-text">Linked Finding Aid ID <span class="text-base-content/50">(optional)</span></span></label>
    <input type="number" name="finding_aid_id" value="0" min="0" class="input input-bordered input-sm w-32">
  </div>
</div>
