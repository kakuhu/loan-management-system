<?php $__env->startSection('title', 'Audit Trail'); ?>

<?php $__env->startSection('content'); ?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Audit Trail</h2>
            <p class="text-muted mb-0">Recent account and loan workflow activity.</p>
        </div>
        <a href="<?php echo e(route('admin.dashboard')); ?>" class="btn btn-outline-secondary">Back to dashboard</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Actor</th>
                        <th>Role</th>
                        <th>Action</th>
                        <th>Record</th>
                        <th>Metadata</th>
                        <th>IP address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $auditLogs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $entry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="text-nowrap"><?php echo e($entry->created_at?->format('Y-m-d H:i:s')); ?></td>
                            <td><?php echo e($entry->actor_name ?? 'Unknown'); ?><?php echo e($entry->actor_id ? ' (#'.$entry->actor_id.')' : ''); ?></td>
                            <td><?php echo e(str_replace('_', ' ', ucfirst($entry->actor_role))); ?></td>
                            <td><?php echo e(str_replace('_', ' ', ucfirst($entry->action))); ?></td>
                            <td><?php echo e($entry->subject_type ? $entry->subject_type.' #'.$entry->subject_id : '—'); ?></td>
                            <td><code><?php echo e(json_encode($entry->metadata ?? [], JSON_UNESCAPED_SLASHES)); ?></code></td>
                            <td><?php echo e($entry->ip_address ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">No audit activity has been recorded.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body">
            <?php echo e($auditLogs->links()); ?>

        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\laravel-app\resources\views/admin/audit-logs.blade.php ENDPATH**/ ?>