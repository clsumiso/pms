<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
<div class="content">
    <style>.po-settings-shell{border:1px solid #d8e6d2;border-radius:12px;background:#fff;box-shadow:0 8px 22px rgba(60,89,47,.08)}.po-settings-shell .head{padding:14px 16px;border-bottom:1px solid #e6ede2;color:#28411c;font-weight:800;font-size:20px}.po-settings-note{background:#f5fbf2;border:1px solid #d7e7cf;padding:12px 14px;border-radius:10px;color:#456140;margin-bottom:14px}</style>
    <div class="po-settings-shell">
        <div class="head">PO Settings</div>
        <div style="padding:16px;">
            <div class="po-settings-note">Build the allowed <strong>Program + Office</strong> combinations for the <strong>Purchase Order</strong> module. Double-click a Program to load its related Offices, then double-click an Office to add that exact pair to the saved access list.</div>
            <form method="post" action="<?php echo admin_url('purchase_order/settings/save'); ?>">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <div class="row">
                    <div class="col-md-6">
                        <label>Programs</label>
                        <select id="po-access-programs" class="form-control" multiple size="10">
                            <?php foreach ($hierarchy_programs as $program): ?>
                            <option value="<?php echo (int) $program->id; ?>"><?php echo htmlspecialchars($program->program_name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="help-block" style="margin-bottom:0;">Double-click a selected Program to load only the Offices related to that Program or Program set.</div>
                    </div>
                    <div class="col-md-6">
                        <label>Related Offices</label>
                        <select id="po-access-offices" class="form-control" multiple size="10">
                            <?php foreach ($hierarchy_offices as $office): ?>
                            <?php $office_program_ids = array_map('intval', $hierarchy_office_program_map[(int) $office->id] ?? []); ?>
                            <option value="<?php echo (int) $office->id; ?>"
                                    data-program-ids="<?php echo htmlspecialchars(implode(',', $office_program_ids)); ?>">
                                <?php echo htmlspecialchars($office->office_name); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="help-block" style="margin-bottom:0;">Double-click an Office to add the exact Program + Office combination below.</div>
                    </div>
                </div>
                <div class="row" style="margin-top:16px;">
                    <div class="col-md-12">
                        <label>Program / Offices Allowed to Access the PO Module</label>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="margin-bottom:0;">
                                <thead>
                                    <tr>
                                        <th style="width:45%;">Program</th>
                                        <th style="width:45%;">Office</th>
                                        <th style="width:10%;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="po-access-pair-body">
                                    <?php if (empty($access_rules)): ?>
                                    <tr class="po-access-empty-row"><td colspan="3" class="text-muted text-center">No Purchase Order access rules selected yet.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($access_rules as $rule): ?>
                                        <tr data-pair-key="<?php echo (int) $rule->program_id; ?>:<?php echo (int) $rule->office_id; ?>">
                                            <td>
                                                <?php echo htmlspecialchars($rule->program_name ?: '—'); ?>
                                                <input type="hidden" name="po_access_pair_program_ids[]" value="<?php echo (int) $rule->program_id; ?>">
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($rule->office_name ?: '—'); ?>
                                                <input type="hidden" name="po_access_pair_office_ids[]" value="<?php echo (int) $rule->office_id; ?>">
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-danger btn-xs po-remove-pair"><i class="fa fa-times"></i></button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div style="margin-top:14px;"><button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Save PO Access Rules</button> <a href="<?php echo admin_url('procurement_request/settings#tab-po-module-access'); ?>" class="btn btn-default">Open in Procurement Settings</a></div>
            </form>
            <hr>
            <div class="table-responsive">
                <table class="table table-hover" style="margin-bottom:0;">
                    <thead><tr><th>Program</th><th>Office</th></tr></thead>
                    <tbody>
                    <?php if (empty($access_rules)): ?>
                        <tr><td colspan="2" class="text-muted text-center">No access rule configured yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($access_rules as $rule): ?>
                        <tr><td><?php echo htmlspecialchars($rule->program_name ?: '—'); ?></td><td><?php echo htmlspecialchars($rule->office_name ?: '—'); ?></td></tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var programSelect = document.getElementById('po-access-programs');
    var officeSelect = document.getElementById('po-access-offices');
    var pairBody = document.getElementById('po-access-pair-body');
    if (!programSelect || !officeSelect || !pairBody) {
        return;
    }

    var officeOptions = Array.prototype.slice.call(officeSelect.options).map(function (option) {
        return {
            value: option.value,
            text: option.text,
            selected: option.selected,
            programIds: String(option.getAttribute('data-program-ids') || '')
        };
    });

    function getSelectedProgramIds() {
        return Array.prototype.slice.call(programSelect.selectedOptions).map(function (option) {
            return String(option.value);
        }).filter(Boolean);
    }

    function getProgramName(programId) {
        var option = Array.prototype.slice.call(programSelect.options).find(function (item) {
            return String(item.value) === String(programId);
        });

        return option ? option.text : 'Program';
    }

    function renderOfficeOptions(selectedProgramIds) {
        officeSelect.innerHTML = '';

        officeOptions.forEach(function (optionData) {
            var officeProgramIds = optionData.programIds.split(',').filter(Boolean);
            var matches = !selectedProgramIds.length || officeProgramIds.some(function (programId) {
                return selectedProgramIds.indexOf(programId) !== -1;
            });

            if (!matches) {
                return;
            }

            var option = document.createElement('option');
            option.value = optionData.value;
            option.text = optionData.text;
            option.setAttribute('data-program-ids', optionData.programIds);
            officeSelect.appendChild(option);
        });
    }

    function renderEmptyState() {
        if (pairBody.querySelectorAll('tr[data-pair-key]').length > 0) {
            return;
        }

        if (!pairBody.querySelector('.po-access-empty-row')) {
            var row = document.createElement('tr');
            row.className = 'po-access-empty-row';
            row.innerHTML = '<td colspan="3" class="text-muted text-center">No Purchase Order access rules selected yet.</td>';
            pairBody.appendChild(row);
        }
    }

    function bindRemoveHandlers(scope) {
        Array.prototype.forEach.call((scope || document).querySelectorAll('.po-remove-pair'), function (button) {
            if (button.getAttribute('data-bound') === '1') {
                return;
            }

            button.setAttribute('data-bound', '1');
            button.addEventListener('click', function () {
                var row = this.closest('tr');
                if (row) {
                    row.remove();
                }
                renderEmptyState();
            });
        });
    }

    function loadMatchingOffices() {
        var selectedProgramIds = getSelectedProgramIds();
        renderOfficeOptions(selectedProgramIds);
    }

    function addOfficePair(officeOption) {
        var selectedProgramIds = getSelectedProgramIds();
        if (!selectedProgramIds.length || !officeOption) {
            return;
        }

        var officeProgramIds = String(officeOption.getAttribute('data-program-ids') || '').split(',').filter(Boolean);
        var programId = selectedProgramIds.find(function (selectedId) {
            return officeProgramIds.indexOf(String(selectedId)) !== -1;
        });

        if (!programId) {
            return;
        }

        var pairKey = String(programId) + ':' + String(officeOption.value);
        if (pairBody.querySelector('tr[data-pair-key="' + pairKey + '"]')) {
            return;
        }

        var emptyRow = pairBody.querySelector('.po-access-empty-row');
        if (emptyRow) {
            emptyRow.remove();
        }

        var row = document.createElement('tr');
        row.setAttribute('data-pair-key', pairKey);
        row.innerHTML =
            '<td>' + getProgramName(programId)
                + '<input type="hidden" name="po_access_pair_program_ids[]" value="' + String(programId) + '"></td>'
            + '<td>' + officeOption.text
                + '<input type="hidden" name="po_access_pair_office_ids[]" value="' + String(officeOption.value) + '"></td>'
            + '<td class="text-center"><button type="button" class="btn btn-danger btn-xs po-remove-pair"><i class="fa fa-times"></i></button></td>';
        pairBody.appendChild(row);
        bindRemoveHandlers(row);
    }

    programSelect.addEventListener('dblclick', function () {
        loadMatchingOffices();
    });

    officeSelect.addEventListener('dblclick', function () {
        var option = officeSelect.options[officeSelect.selectedIndex];
        addOfficePair(option);
    });

    bindRemoveHandlers(document);
    renderEmptyState();
});
</script>
<?php init_tail(); ?>
