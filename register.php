
<!doctype html>
<html lang="en" data-bs-theme="auto">
  <head><script src="/docs/5.3/assets/js/color-modes.js"></script>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="">
    <meta name="author" content="Mark Otto, Jacob Thornton, and Bootstrap contributors">
    <meta name="generator" content="Hugo 0.111.3">
    <title>ገነተ ጽጌ</title>

    <link rel="canonical" href="https://getbootstrap.com/docs/5.3/examples/checkout/">

    

    

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-KK94CHFLLe+nY2dmCWGMq91rCGa5gtU4mk92HdvYe+M/SXH301p5ILy+dN9+nJOZ" crossorigin="anonymous">

    <!-- Favicons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<meta name="theme-color" content="#712cf9">
<style type="text/css">
*,
*::before,
*::after {
    box-sizing: border-box;
}

html,
body {
    overflow-x: hidden;
}

img,
svg,
video {
    max-width: 100%;
    height: auto;
}
  
.custom-file-upload {
    border: 1px solid #ccc;
    display: inline-block;
    padding: 6px 12px;
    cursor: pointer;
}

  input[type="file"] {
    display: none;
}

@media (max-width: 767.98px) {
    body {
        font-size: .95rem;
    }

    .container,
    .container-fluid {
        max-width: 100%;
        padding-left: 1rem;
        padding-right: 1rem;
    }

    .py-5 {
        padding-top: 2rem !important;
        padding-bottom: 2rem !important;
    }

    .lead,
    .fs-4 {
        font-size: 1rem !important;
    }

    .form-control,
    .form-select,
    .btn,
    .custom-file-upload {
        min-height: 44px;
    }

    .custom-file-upload,
    button[type="submit"] {
        width: 100% !important;
    }

    .form-check-label {
        overflow-wrap: anywhere;
    }
}
</style>

    <style>
      .bd-placeholder-img {
        font-size: 1.125rem;
        text-anchor: middle;
        -webkit-user-select: none;
        -moz-user-select: none;
        user-select: none;
      }

      @media (min-width: 768px) {
        .bd-placeholder-img-lg {
          font-size: 3.5rem;
        }
      }

      .b-example-divider {
        width: 100%;
        height: 3rem;
        background-color: rgba(0, 0, 0, .1);
        border: solid rgba(0, 0, 0, .15);
        border-width: 1px 0;
        box-shadow: inset 0 .5em 1.5em rgba(0, 0, 0, .1), inset 0 .125em .5em rgba(0, 0, 0, .15);
      }

      .b-example-vr {
        flex-shrink: 0;
        width: 1.5rem;
        height: 100vh;
      }

      .bi {
        vertical-align: -.125em;
        fill: currentColor;
      }

      .nav-scroller {
        position: relative;
        z-index: 2;
        height: 2.75rem;
        overflow-y: hidden;
      }

      .nav-scroller .nav {
        display: flex;
        flex-wrap: nowrap;
        padding-bottom: 1rem;
        margin-top: -1px;
        overflow-x: auto;
        text-align: center;
        white-space: nowrap;
        -webkit-overflow-scrolling: touch;
      }

    </style>

    
    <!-- Custom styles for this template -->
    <link href="checkout.css" rel="stylesheet">
  </head>
  <body class="bg-body-tertiary">
    <svg xmlns="http://www.w3.org/2000/svg" style="display: none;">
      <symbol id="check2" viewBox="0 0 16 16">
        <path d="M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0z"/>
      </symbol>
      <symbol id="circle-half" viewBox="0 0 16 16">
        <path d="M8 15A7 7 0 1 0 8 1v14zm0 1A8 8 0 1 1 8 0a8 8 0 0 1 0 16z"/>
      </symbol>
      <symbol id="moon-stars-fill" viewBox="0 0 16 16">
        <path d="M6 .278a.768.768 0 0 1 .08.858 7.208 7.208 0 0 0-.878 3.46c0 4.021 3.278 7.277 7.318 7.277.527 0 1.04-.055 1.533-.16a.787.787 0 0 1 .81.316.733.733 0 0 1-.031.893A8.349 8.349 0 0 1 8.344 16C3.734 16 0 12.286 0 7.71 0 4.266 2.114 1.312 5.124.06A.752.752 0 0 1 6 .278z"/>
        <path d="M10.794 3.148a.217.217 0 0 1 .412 0l.387 1.162c.173.518.579.924 1.097 1.097l1.162.387a.217.217 0 0 1 0 .412l-1.162.387a1.734 1.734 0 0 0-1.097 1.097l-.387 1.162a.217.217 0 0 1-.412 0l-.387-1.162A1.734 1.734 0 0 0 9.31 6.593l-1.162-.387a.217.217 0 0 1 0-.412l1.162-.387a1.734 1.734 0 0 0 1.097-1.097l.387-1.162zM13.863.099a.145.145 0 0 1 .274 0l.258.774c.115.346.386.617.732.732l.774.258a.145.145 0 0 1 0 .274l-.774.258a1.156 1.156 0 0 0-.732.732l-.258.774a.145.145 0 0 1-.274 0l-.258-.774a1.156 1.156 0 0 0-.732-.732l-.774-.258a.145.145 0 0 1 0-.274l.774-.258c.346-.115.617-.386.732-.732L13.863.1z"/>
      </symbol>
      <symbol id="sun-fill" viewBox="0 0 16 16">
        <path d="M8 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM8 0a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0v-2A.5.5 0 0 1 8 0zm0 13a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0v-2A.5.5 0 0 1 8 13zm8-5a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1 0-1h2a.5.5 0 0 1 .5.5zM3 8a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1 0-1h2A.5.5 0 0 1 3 8zm10.657-5.657a.5.5 0 0 1 0 .707l-1.414 1.415a.5.5 0 1 1-.707-.708l1.414-1.414a.5.5 0 0 1 .707 0zm-9.193 9.193a.5.5 0 0 1 0 .707L3.05 13.657a.5.5 0 0 1-.707-.707l1.414-1.414a.5.5 0 0 1 .707 0zm9.193 2.121a.5.5 0 0 1-.707 0l-1.414-1.414a.5.5 0 0 1 .707-.707l1.414 1.414a.5.5 0 0 1 0 .707zM4.464 4.465a.5.5 0 0 1-.707 0L2.343 3.05a.5.5 0 1 1 .707-.707l1.414 1.414a.5.5 0 0 1 0 .708z"/>
      </symbol>
    </svg>
    
<div class="container">
  <main>
    <div class="py-5 text-center">
      <img class="d-block mx-auto mb-4" src="assets/img/logo .png" alt="" width="72" height="72">
      <h2>የ አባላት መመዝገቢያ ሰነድ</h2>
      <hr>
      <p class="lead">የመናገሻ ገነተ ጽጌ ቅዱስ ጊዮርጊስ ቤተክርስቲያን ሰንበት ት/ቤት የአባልነት ቅጽ</p>
    </div>

    <!--<div class="row g-5">
      <div class="col-md-5 col-lg-4 order-md-last">
        <h4 class="d-flex justify-content-between align-items-center mb-3">
          <span class="text-primary">Your cart</span>
          <span class="badge bg-primary rounded-pill">3</span>
        </h4>
        <ul class="list-group mb-3">
          <li class="list-group-item d-flex justify-content-between lh-sm">
            <div>
              <h6 class="my-0">Product name</h6>
              <small class="text-body-secondary">Brief description</small>
            </div>
            <span class="text-body-secondary">$12</span>
          </li>
          <li class="list-group-item d-flex justify-content-between lh-sm">
            <div>
              <h6 class="my-0">Second product</h6>
              <small class="text-body-secondary">Brief description</small>
            </div>
            <span class="text-body-secondary">$8</span>
          </li>
          <li class="list-group-item d-flex justify-content-between lh-sm">
            <div>
              <h6 class="my-0">Third item</h6>
              <small class="text-body-secondary">Brief description</small>
            </div>
            <span class="text-body-secondary">$5</span>
          </li>
          <li class="list-group-item d-flex justify-content-between bg-body-tertiary">
            <div class="text-success">
              <h6 class="my-0">Promo code</h6>
              <small>EXAMPLECODE</small>
            </div>
            <span class="text-success">−$5</span>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span>Total (USD)</span>
            <strong>$20</strong>
          </li>
        </ul>

        <form class="card p-2">
          <div class="input-group">
            <input type="text" class="form-control" placeholder="Promo code">
            <button type="submit" class="btn btn-secondary">Redeem</button>
          </div>
        </form>
      </div>-->
      <div class="container">
        <h4 class="mb-3">የአባልነት ቅጽ</h4>
        <form class="needs-validation" novalidate>
          <div class="row g-3">
            <div class="col-sm-4">
              <label for="firstName" class="form-label">ሙሉ ስም</label>
              <input type="text" class="form-control" id="firstName" placeholder="" value="" required>
              <div class="invalid-feedback">
                Valid first name is required.
              </div>
            </div>

            <div class="col-sm-4">
              <label for="lastName" class="form-label">የአባት ስም</label>
              <input type="text" class="form-control" id="lastName" placeholder="" value="" required>
              <div class="invalid-feedback">
                Valid last name is required.
              </div>
            </div>

            <div class="col-sm-4">
              <label for="lastName" class="form-label">የአያት ስም</label>
              <input type="text" class="form-control" id="gfathername" placeholder="" value="" required>
              <div class="invalid-feedback">
                Valid last name is required.
              </div>
            </div>

             <div class="col-sm-4">
              <label for="lastName" class="form-label">ክርስትና ስም</label>
              <input type="text" class="form-control" id="gfathername" placeholder="ክርስትና ስም" value="" required>
              <div class="invalid-feedback">
                Valid last name is required.
              </div>
            </div>

            <div class="col-sm-4">
              <label for="username" class="form-label">የትውልድ ዘመን</label>
              <div class="input-group has-validation">
                <input type="date" class="form-control" id="username" placeholder="የትውልድ ዘመን" required>
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-sm-4">
              <label for="email" class="form-label">ኢሜል <span class="text-body-secondary">(Optional)</span></label>
              <input type="email" class="form-control" id="email" placeholder="you@example.com">
              <div class="invalid-feedback">
                Please enter a valid email address for shipping updates.
              </div>
            </div>

            <div class="col-sm-4">
              <label for="username" class="form-label">ዜግነት</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="ዜግነት" required>
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-sm-4">
              <label for="username" class="form-label">አድራሻ</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="ልዩ የቦታ መጠሪያ" required>
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <label for="username" class="form-label">ክ/ከተማ</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="ክ/ከተማ" required>
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <label for="username" class="form-label">ቀበሌ/ወረዳ</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="ቀበሌ/ወረዳ" required>
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <label for="username" class="form-label">የቤ.ቁ</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="የቤ.ቁ" required>
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-sm-4">
              <label for="username" class="form-label">ስልክ ቁጥር የቤት</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="ስልክ ቁጥር የቤት" >
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-sm-4">
              <label for="username" class="form-label">ሞባይል</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="ሞባይል" >
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-sm-4">
              <label for="username" class="form-label">የጋብቻ ሁኔታ</label>
              <div class="input-group has-validation">
               <div class="form-check me-2">
                      <input class="form-check-input" type="radio" name="flexRadioDefault" id="flexRadioDefault1">
                      <label class="form-check-label" for="flexRadioDefault1">
                        ያገባ
                      </label>
                    </div>
                    <div class="form-check me-2">
                      <input class="form-check-input" type="radio" name="flexRadioDefault" id="flexRadioDefault2" checked>
                      <label class="form-check-label" for="flexRadioDefault2">
                        ያላገባ
                      </label>
                    </div>
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <hr>
            <div class="col-md-4">
              <label for="username" class="form-label">ያገቡ ከሆነ የባለቤቱ/ቷ ስም</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="የባለቤቱ/ቷ ስም" >
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <label for="username" class="form-label">የባለቤቱ/ቷ የክርስትና ስም</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="የባለቤቱ/ቷ የክርስትና ስም" >
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <label for="username" class="form-label">የባለቤቱ/ቷ ስልክ ቁጥር</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="ሞባይል" >
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <label for="username" class="form-label">የንስሐ አባት ስም</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="የንስሐ አባት ስም" >
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <label for="username" class="form-label">የሚያገለግሉበት ደብር</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="የሚያገለግሉበት ደብር" >
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <hr> 
            <div class="col-md-4">
              <label for="country" class="form-label">የትምህርት ደረጃ</label>
              <select class="form-select" id="country" required>
                <option value="" disabled>ይምረጡ...</option>
                <option>ከ 1 እስከ 8</option>
                <option>ከ 9 እስከ 12</option>
                <option>ሰርተፍኬት</option>                
                <option>ዲፕሎማ</option>
                <option>ዲግሪ</option>
                <option>ማስተር</option>
                <option>ከዚያ በላይ</option>
              </select>
              <div class="invalid-feedback">
                Please select a valid country.
              </div>
            </div>

            <div class="col-md-4">
              <label for="country" class="form-label">የመንፈሳዊ ትምህርት ደረጃ</label>
              <select class="form-select" id="country" required>
                <option value="" disabled>ይምረጡ...</option>
                <option>ቀዳማይ</option>
                <option>ካልዓይ</option>
                <option>ሣልሳይ 1ኛ </option>                
                <option>ሣልሳይ 2ኛ </option>
                <option>ራብዓይ</option>
              </select>
              <div class="invalid-feedback">
                Please select a valid country.
              </div>
            </div>

            <div class="col-md-4">
              <label for="country" class="form-label">የመንፈሳዊ ትምህርት ደረጃ</label>
              <select class="form-select" id="country" required>
                <option value="" disabled>ይምረጡ...</option>
                 <option>ሰርተፍኬት</option>                
                <option>ዲፕሎማ</option>
                <option>ዲግሪ</option>
                <option>ማስተር</option>
                <option>ከዚያ በላይ</option>
              </select>
              <div class="invalid-feedback">
                Please select a valid country.
              </div>
            </div>

            <hr>
            <h3>በቤተክርስቲያንዋ መንፈሳዊ ኮሌጅ የተማሩ ከሆነ</h3>

            <div class="col-md-4">
              <label for="country" class="form-label">የትምህርት ደረጃ</label>
              <select class="form-select" id="country" required>
                <option value="" disabled>ይምረጡ...</option>
                <option>ከ 1 እስከ 8</option>
                <option>ከ 9 እስከ 12</option>
                <option>ሰርተፍኬት</option>                
                <option>ዲፕሎማ</option>
                <option>ዲግሪ</option>
                <option>ማስተር</option>
                <option>ከዚያ በላይ</option>
              </select>
              <div class="invalid-feedback">
                Please select a valid country.
              </div>
            </div>

            <div class="col-md-4">
              <label for="username" class="form-label">የተማሩበት ተቋም ስም</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="የተማሩበት ተቋም ስም" >
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

             <div class="col-md-4">
              <label for="username" class="form-label">የተለየ ችሎታ /ልዩ ዝንባሌ ካለዎት ይግለጹ</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="የተለየ ችሎታ /ልዩ ዝንባሌ" >
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>
        <hr>
         <div class="col-sm-4">
              <label for="username" class="form-label">የከዚህ በፊት በሌላ ሃይማኖት ነበሩ?</label>
              <div class="input-group has-validation">
               <div class="form-check me-2">
                      <input class="form-check-input" type="radio" name="flexRadioDefault" id="flexRadioDefault1">
                      <label class="form-check-label" for="flexRadioDefault1">
                        ነበርኩ
                      </label>
                    </div>
                    <div class="form-check me-2">
                      <input class="form-check-input" type="radio" name="flexRadioDefault" id="flexRadioDefault2" checked>
                      <label class="form-check-label" for="flexRadioDefault2">
                        አልነበርኩም
                      </label>
                    </div>
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <label for="username" class="form-label">ከነበሩ በምን እና ለምን ያህል ጊዜ እንደሆነ ይግለጹ</label>
               <div class="form-floating">
            <textarea class="form-control" placeholder="Leave a comment here" id="floatingTextarea2" style="height: 100px"></textarea>
            <label for="floatingTextarea2">በምን እና ለምን ያህል ጊዜ</label>
          </div>
        </div>

            <div class="col-md-4">
              <label for="username" class="form-label">እንዴት ወደዚህች ቤተክርስቲያን ተመለሱ</label>
               <div class="form-floating">
            <textarea class="form-control" placeholder="Leave a comment here" id="floatingTextarea2" style="height: 100px"></textarea>
            <label for="floatingTextarea2">በዝርዝር ያስቀምጡ</label>
          </div>
        </div>

        <hr>

         <div class="col-sm-4">
              <label for="username" class="form-label">በሌላ ሰ/ት ት/ቤት ወይም ማህበር ተሳትፈው ያውቃሉ? </label>
              <div class="input-group has-validation">
               <div class="form-check me-2">
                      <input class="form-check-input" type="radio" name="flexRadioDefault" id="flexRadioDefault1">
                      <label class="form-check-label" for="flexRadioDefault1">
                        ተሳትፊያለው
                      </label>
                    </div>
                    <div class="form-check me-2">
                      <input class="form-check-input" type="radio" name="flexRadioDefault" id="flexRadioDefault2" checked>
                      <label class="form-check-label" for="flexRadioDefault2">
                        አልተሳተፍኩም
                      </label>
                    </div>
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <label for="username" class="form-label">ከተሳተፉ የትና በምን እንደሆነ ይግለጹ</label>
               <div class="form-floating">
            <textarea class="form-control" placeholder="Leave a comment here" id="floatingTextarea2" style="height: 100px"></textarea>
            <label for="floatingTextarea2">በዝርዝር ያስቀምጡ</label>
          </div>
        </div>

            <div class="col-md-4">
              <label for="username" class="form-label">ለምን ወደዚህ ሰ/ት ት/ቤት ቀይረው መጡ?</label>
               <div class="form-floating">
            <textarea class="form-control" placeholder="Leave a comment here" id="floatingTextarea2" style="height: 100px"></textarea>
            <label for="floatingTextarea2">በዝርዝር ያስቀምጡ</label>
          </div>
        </div>

             <div class="col-md-4">
              <label for="username" class="form-label">በምን ያህል ጊዜ</label>
              <div class="input-group has-validation">
                <input type="text" class="form-control" id="username" placeholder="የተለየ ችሎታ /ልዩ ዝንባሌ" >
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>

          <div class="col-md-4">
              <label for="country" class="form-label">አሁን የሚገኙበት ሁኔታ </label>
              <select class="form-select" id="country" required>
                <option value="">Choose...</option>
                <option>በትምህርት</option>
                <option>በሥራ</option>
                <option>ሥራ ፈላጊ</option>
              </select>
              <div class="invalid-feedback">
                ትክክለኛ መረጃ አላስገቡም! 
              </div>
            </div>


            <div class="col-md-4">
              <label for="address2" class="form-label">በሥራ ከሆነ በምን ሙያ <span class="text-body-secondary">(Optional)</span></label>
              <input type="text" class="form-control" id="address2" placeholder="የሥራ ዘርፍ">
            </div>

            <div class="col-md-4">
              <label for="address2" class="form-label">የሚሰሩበት መስሪያ ቤት</label>
              <input type="text" class="form-control" id="address2" placeholder="የመሥሪያ ቤት ስም">
            </div>

            <div class="col-md-4">
              <label for="address2" class="form-label">የሚሰሩበት መስሪያ ቤት አድራሻ</label>
              <input type="text" class="form-control" id="address2" placeholder="የመሥሪያ ቤት ስም">
            </div>

            <div class="col-md-4">
              <label for="address2" class="form-label">የሚሰሩበት መስሪያ ቤት የቅርብ ተጠሪ</label>
              <input type="text" class="form-control" id="address2" placeholder="የመሥሪያ ቤት ስም">
            </div>

          <hr class="my-4">

           <div class="col-md-4">
              <label for="username" class="form-label">ቋሚ አባል ወይስ ተባባሪ አባል መሆን ይፈልጋሉ ?</label>
              <div class="input-group has-validation">
               <div class="form-check me-2">
                      <input class="form-check-input" type="radio" name="flexRadioDefault" id="flexRadioDefault1">
                      <label class="form-check-label" for="flexRadioDefault1">
                        ቋሚ አባል
                      </label>
                    </div>
                    <div class="form-check me-2">
                      <input class="form-check-input" type="radio" name="flexRadioDefault" id="flexRadioDefault2" checked>
                      <label class="form-check-label" for="flexRadioDefault2">
                        ተባባሪ አባል
                      </label>
                    </div>
              <div class="invalid-feedback">
                  ትክክለኛ መረጃ አላስገቡም! 
                </div>
              </div>
            </div>


            <!--- image test ---> 
          <div class="col-md-4">
              <div class="row">
                <div class="col mt-3">

            <label for="file-upload" class="custom-file-upload bg-warning text-dark">
              ፎቶውን ይምረጡ
                <i class="bi bi-camera-fill"></i>
            </label>
            <input id="file-upload" name="photo" type="file" onchange="readURL(this);"/>
            
          </div> 

         <div class="col">
            <img class="d-block mx-auto mb-4" src="#" alt="ፎቶው እዚህ ጋር ይታያል" width="50" height="50" id="blah">
            </div> 
          </div>
        </div>


            <!-- image test --->



            <hr>
          </div>


          <div class="form-check">
            <input type="checkbox" class="form-check-input" id="same-address" required>
            <label class="form-check-label" for="same-address">በመጽሐፈ ዜና መዋዕል 29፥11 ላይ ልጆቼ ሆይ በፊቴ ትቆሙ ታገለግሉ ዘንድ አገልጋዮችም ትሆኑ ዘንድ መርጦአችኋል እና ቸል አትበሉ። " ተብሎ እንደተጻፈ ቀጥተኛዋን የኦርቶዶክሳዊት ተዋሕዶ ቤተክርስቲያን ለማገልገል ሙሉ ፈቃደኛ ሆኜ የዚህ ስ/ት ት/ቤት አባል ለመሆን ቀደም ብሎ የተመዘገብኩ መሆኔና አሁንም በሰ/ት ት/ቤቱ መተዳደሪያ ደንብ መሰረት ከእኔ የሚፈለግብኝን ሁሉ ለመፈጸም ለቤተክርስቲያን እድገት የድርሻዬን አስተዋጽኦ ለማድረግ በህያው እግዚአብሔር ስም ቃል ገብቻለሁ። </label>
          </div>

          <hr class="my-4">

          <button class="w-25  btn btn-primary btn-lg" type="submit">ይመዝገቡ</button>
        </form>
      </div>
   <!-- </div>-->
  </main>

  <footer class="my-5 pt-5 text-body-secondary text-center text-small">
    <p class="mb-1">&copy; 2015  የመናገሻ ገነተ ጽጌ ቅዱስ ጊዮርጊስ ቤተክርስቲያን ሰንበት ት/ቤት</p>
    <ul class="list-inline">
      <li class="list-inline-item"><a href="#">Privacy</a></li>
      <li class="list-inline-item"><a href="#">Terms</a></li>
      <li class="list-inline-item"><a href="#">Support</a></li>
    </ul>
  </footer>
</div>


     <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ENjdO4Dr2bkBIFxQpeoTz1HIcje39Wm4jDKdf19U8gI4ddQ3GYNS7NTKfAdVQSZe" crossorigin="anonymous"></script>

      <script src="checkout.js"></script>
      <script type="text/javascript">
   function readURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();

                reader.onload = function (e) {
                    $('#blah')
                        .attr('src', e.target.result)
                        .width(150)
                        .height(200);
                };

                reader.readAsDataURL(input.files[0]);
            }
        }
</script>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

  </body>
</html>
