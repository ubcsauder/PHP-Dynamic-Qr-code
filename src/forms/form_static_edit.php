<fieldset>

    <div class="col-sm-4">
        <div class="form-group">
            <label for="filename">Filename *</label>
            <p>N.B. You can change the name of the file visible in the table, however a new qr code will NOT be generated</p>
            <input type="text" name="filename" value="<?= htmlspecialchars($static_qrcode['filename'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" placeholder="Filename" class="form-control" required="required" id = "filename">
        </div> 
    </div>

    <?php if($_SESSION['type'] ===  'super') { ?>
        <div class="col-sm-4">
            <div class="form-group">
                <label for="id_owner">Owner *</label>
                <select name="id_owner" class="form-control" required="required">
                    <?php
                    require_once BASE_PATH . '/lib/Users/Users.php';
                    $users_instance = new Users();

                    if(isset($static_qrcode['id_owner'])) {
                        $owner = $users_instance->getUser($static_qrcode['id_owner']);
                        echo "<option selected value=\"" . $owner["id"] . "\">" . htmlspecialchars($owner['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</option>";
                    }
                    echo "<option value=\"\">All</option>";

                    $users = $users_instance->getAllUsers();
                    foreach ($users as $user) {
                        ?>
                        <option value="<?php echo $user["id"];?>"><?= htmlspecialchars($user['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>
    <?php } else { ?>
        <input type="hidden" name="id_owner" value="<?php echo $_SESSION["user_id"];?>"/>
    <?php } ?>

    <input type="hidden" name="id" value="<?php echo $static_qrcode['id'];?>"/>
    <input type="hidden" name="edit" value="true"/>
</fieldset>