<?php defined('BASEPATH') or exit('No direct script access allowed');

if (!function_exists('procurement_workflow_button_html')) {
    function procurement_workflow_button_html($options = array())
    {
        $label = isset($options['label']) ? $options['label'] : 'Workflow Maps';
        $modal_id = isset($options['modal_id']) ? $options['modal_id'] : 'procurementWorkflowModal';
        $extra_class = isset($options['class']) ? trim($options['class']) : '';

        return '<a href="#" class="btn btn-sm pm-workflow-btn' . ($extra_class !== '' ? ' ' . htmlspecialchars($extra_class, ENT_QUOTES, 'UTF-8') : '') . '" data-toggle="modal" data-target="#' . htmlspecialchars($modal_id, ENT_QUOTES, 'UTF-8') . '"><i class="fa fa-sitemap"></i> ' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a>';
    }
}

if (!function_exists('procurement_workflow_modal_html')) {
    function procurement_workflow_modal_html($options = array())
    {
        $modal_id = isset($options['modal_id']) ? $options['modal_id'] : 'procurementWorkflowModal';
        $title = isset($options['title']) ? $options['title'] : 'PPMP/Supplemental PPMP Workflow Map';
        $steps = isset($options['steps']) && is_array($options['steps']) ? $options['steps'] : procurement_get_workflow_steps();

        $badge_colors = array(
            'bg-green'   => '#2d7f1f',
            'bg-orange'  => '#c5850c',
            'bg-primary' => '#2f6d9b',
            'bg-warning' => '#8f6d1d',
            'bg-info'    => '#31708f',
            'bg-purple'  => '#7a3fb0',
            'bg-danger'  => '#b7423a',
            'bg-dark'    => '#305b87',
            'bg-success' => '#258f54',
        );

        ob_start();
        ?>
        <div class="modal fade pm-workflow-modal" id="<?php echo htmlspecialchars($modal_id, ENT_QUOTES, 'UTF-8'); ?>" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" style="width:92%;max-width:980px;">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
                        <h4 class="modal-title"><i class="fa fa-sitemap"></i> <?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h4>
                    </div>
                    <div class="modal-body">
                        <?php if (!empty($steps)): ?>
                            <?php foreach ($steps as $index => $step): ?>
                                <div class="pm-workflow-step">
                                    <div class="pm-workflow-step-inner">
                                        <div class="pm-workflow-badge" style="background:<?php echo isset($badge_colors[$step['badge_class']]) ? $badge_colors[$step['badge_class']] : '#2d7f1f'; ?>;">
                                            <?php echo (int) $step['number']; ?>
                                        </div>
                                        <div class="pm-workflow-copy">
                                            <div class="pm-workflow-copy-row">
                                                <div>
                                                    <div class="pm-workflow-role"><?php echo htmlspecialchars($step['role_label'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                    <div class="pm-workflow-assigned"><?php echo htmlspecialchars($step['assigned_to'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                    <div class="pm-workflow-summary"><?php echo htmlspecialchars($step['summary'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                </div>
                                                <div class="pm-workflow-trail"><?php echo htmlspecialchars($step['trail'], ENT_QUOTES, 'UTF-8'); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php if ($index < count($steps) - 1): ?>
                                    <div class="pm-workflow-arrow">&#8595;</div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center text-muted" style="padding:20px 10px;">No workflow stages are configured yet.</div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }
}
