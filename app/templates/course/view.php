<table class="table table-sm table-striped" width="100%" cellspacing="0">
    <thead>
        <tr>
            <th style="width: 40%;">Field</th>
            <th>Value</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($fields as $field): ?>
            <tr>
                <td><?php echo $field['title']; ?></td>
                <td><?php echo (isset($metaValues[$field['id']]) && $field['ti_field'] == 0 ? $metaValues[$field['id']] : (isset($courseValues[$field['slug']]) ? $courseValues[$field['slug']] : (isset($customValues[$field['slug']]) ? $customValues[$field['slug']] : ''))); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>