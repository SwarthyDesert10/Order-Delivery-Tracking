<?php
// The last two columns of the admin's tables: the status, then the buttons that change it.
// Before requiring it, a page sets $id, $active, and $deleteQuestion (or null if there is no Delete button).
?>
<td><span class="status <?= $active ? 'active' : 'inactive' ?>"><?= $active ? 'Active' : 'Inactive' ?></span></td>
<td>
    <form class="row-buttons" method="post">
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <button class="btn btn-small <?= $active ? 'btn-warning' : 'btn-success' ?>" name="action" value="toggle"><?=
            $active ? 'Deactivate' : 'Activate' ?></button>
        <?php if ($deleteQuestion !== null): ?>
            <!-- confirm() asks first, and the form is only sent if the admin presses OK -->
            <button class="btn btn-small btn-danger" name="action" value="delete"
                    onclick="return confirm('<?= e($deleteQuestion) ?>')">Delete</button>
        <?php endif; ?>
    </form>
</td>
