<?php 
include "../includes/header.php";

?>
<main>
  <div class="container py-4">
    <header class="pb-3 mb-4 border-bottom">
      <a href="register.php" class="d-flex align-items-center text-dark text-decoration-none">
      
        <span class="fs-4">Jumbotron example</span>
      </a>
    </header>

    <div class="p-5 mb-4 bg-body-tertiary rounded-3">
      <div class="container-fluid py-5">
      	<div class="row">
      		<div class="col-md-4">
	      	<div class="card" style="width: 18rem;">
			  <img src="assets/img/logo .png" class="card-img-top" alt="...">
			  
			   <ul class="list-group">
				  <li class="list-group-item">ስም፡ አበበ ከበደ </li>
				  <li class="list-group-item">ክርስትና ስም ፡ ገብረማርያም</li>
				  <li class="list-group-item">የትውልድ ዘመን ፡ 1982 </li>
				  <li class="list-group-item">ስልክ ቁጥር ፡ 0901020304 </li>
				  <li class="list-group-item">አድራሻ ፡ ፒያሳ ጣልያን ሰፈር አካባቢ</li>
				</ul>
			</div>
		</div>
		<div class="col-md-7">
        <h1 class="display-5 fw-bold">አበበ ከበደ</h1>
        <p class="col-md-8 fs-4">Using a series of utilities, you can create this jumbotron, just like the one in previous versions of Bootstrap. Check out the examples below for how you can remix and restyle it to your liking.</p>
        <button class="btn btn-primary btn-lg" type="button">Example button</button>
      	</div>
      </div>
      </div>
    </div>

    <div class="row align-items-md-stretch">
      <div class="col-md-6">
        <div class="h-100 p-5 text-bg-dark rounded-3">
          <h2>Change the background</h2>
          <p>Swap the background-color utility and add a `.text-*` color utility to mix up the jumbotron look. Then, mix and match with additional component themes and more.</p>
          <button class="btn btn-outline-light" type="button">Example button</button>
        </div>
      </div>
      <div class="col-md-6">
        <div class="h-100 p-5 bg-body-tertiary border rounded-3">
          <h2>Add borders</h2>
          <p>Or, keep it light and add a border for some added definition to the boundaries of your content. Be sure to look under the hood at the source HTML here as we've adjusted the alignment and sizing of both column's content for equal-height.</p>
          <button class="btn btn-outline-secondary" type="button">Example button</button>
        </div>
      </div>
    </div>

    <footer class="pt-3 mt-4 text-body-secondary border-top">
      &copy; 2023
    </footer>
  </div>
</main>



<?php

include "includes/footer.php";
	?>