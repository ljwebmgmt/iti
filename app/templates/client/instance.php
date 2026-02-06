<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
          <h6 class="m-0 font-weight-bold text-primary"><?php echo $header_title; ?></h6>
        </div>
        <div class="card-body">
            <form class="redirect-form" data-redirect="<?php echo HTTP_MAIN_SERVER; ?>customer/list" method="POST">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="name" class="required">Name: </label>
                        <input type="text" class="form-control" name="name" id="name" value="<?php echo $customer['name']; ?>" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="domain">Domain: </label>
                        <input type="text" class="form-control" name="domain" id="domain" required>
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-2">
                        <label>&nbsp;</label>
                        <p class="form-control-plaintext">.learninghubstore.com</p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="email">Email: </label>
                        <input type="email" class="form-control" name="email" id="email" value="<?php echo $customer['email']; ?>" required />
                        <div class="invalid-feedback">This field is required.</div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="password">Password: </label>
                        <div class="input-group mb-3">
                          <input type="text" class="form-control" value="<?php echo $password; ?>" readonly>
                          <div class="input-group-append">
                            <button class="btn btn-primary" type="button">Copy</button>
                          </div>
                        </div>
                    </div>
                    <input type="hidden" name="password" value="<?php echo $password; ?>">
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="logo">Logo: </label>
                        <div class="custom-file">
                          <input type="file" class="custom-file-input" id="logo" name="logo" required>
                          <label class="custom-file-label" for="logo">Choose file</label>
                          <div class="invalid-feedback">This field is required.</div>
                        </div>
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">Submit</button>                    
                </div>
                <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
            </form>
        </div>
    </div>
</div>