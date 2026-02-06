<div class="row justify-content-center">

  <div class="col-xl-10 col-lg-12 col-md-9">

    <div class="card o-hidden border-0 shadow-lg my-5">
      <div class="card-body p-0">
        <!-- Nested Row within Card Body -->
        <div class="row">
          <div class="col-lg-6 d-none d-lg-flex bg-light text-gray-900 align-items-center">
            <div class="row p-5">
              <div class="col-lg-12 p-0">
                <img src="<?php echo HTTP_IMAGE; ?>logo.png" class="img-fluid mt-2" />
              </div>
            </div>
          </div>
          <div class="col-lg-6">
            <div class="p-5">
              <div class="col-lg-12 mb-5 d-md-none">
                <img src="<?php echo HTTP_IMAGE; ?>logo.png" class="img-fluid mt-2" />
              </div>
              <div class="text-center">
                <h1 class="h4 text-gray-900 mb-4">Happy <?php echo date('l'); ?>!</h1>
              </div>
              <form class="user">
                <div class="form-group">
                  <input type="email" name="email" class="form-control form-control-user" placeholder="Enter Email Address...">
                </div>
                <div class="form-group">
                  <input type="password" name="password" class="form-control form-control-user" placeholder="Password">
                </div>
                <div class="form-group">
                  <div class="custom-control custom-checkbox small">
                    <input type="checkbox" class="custom-control-input" id="customCheck" name="remember_me">
                    <label class="custom-control-label" for="customCheck">Remember Me</label>
                  </div>
                </div>
                <button type="button" class="btn btn-primary btn-user btn-block btn-submit">Login</button>
              </form>
              <hr>
              <div class="text-center">
                <a class="small" href="<?php echo HTTP_MAIN_SERVER; ?>forgot_password">Forgot Password?</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>