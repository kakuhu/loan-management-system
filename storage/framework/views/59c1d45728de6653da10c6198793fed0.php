<?php $__env->startSection('title', $isEditing ? 'Edit User' : 'Create User'); ?>

<?php $__env->startSection('content'); ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card p-4">
                <h2 class="mb-4"><?php echo e($isEditing ? 'Edit User' : 'Create User'); ?></h2>

                <?php if($errors->any()): ?>
                    <div class="alert alert-danger">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div><?php echo e($error); ?></div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo e($isEditing ? route('admin.users.update', $account) : route('admin.users.store')); ?>">
                    <?php echo csrf_field(); ?>
                    <?php if($isEditing): ?>
                        <?php echo method_field('PUT'); ?>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input id="name" name="name" type="text" class="form-control" value="<?php echo e(old('name', $account->name)); ?>" maxlength="255" required>
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input id="username" name="username" type="text" class="form-control" value="<?php echo e(old('username', $account->username)); ?>" maxlength="255" autocomplete="username" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" name="email" type="email" class="form-control" value="<?php echo e(old('email', $account->email)); ?>" maxlength="255" autocomplete="email" required>
                        <div class="form-text">Password recovery links will be sent to this address.</div>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select id="role" name="role" class="form-select" required>
                            <?php $__currentLoopData = $roleLabels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($value); ?>" <?php if(old('role', $account->role) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label"><?php echo e($isEditing ? 'Set new password (optional)' : 'Initial password'); ?></label>
                        <input id="password" name="password" type="password" class="form-control" minlength="8" autocomplete="new-password" <?php if(!$isEditing): echo 'required'; endif; ?>>
                        <?php if($isEditing): ?>
                            <div class="form-text">Leave blank to keep the current password.</div>
                        <?php else: ?>
                            <div class="form-text">Share the initial password with the user through a secure channel.</div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Confirm <?php echo e($isEditing ? 'new password' : 'initial password'); ?></label>
                        <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" minlength="8" autocomplete="new-password" <?php if(!$isEditing): echo 'required'; endif; ?>>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><?php echo e($isEditing ? 'Save Changes' : 'Create User'); ?></button>
                        <a href="<?php echo e(route('admin.users.index')); ?>" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\laravel-app\resources\views/admin/users/form.blade.php ENDPATH**/ ?>