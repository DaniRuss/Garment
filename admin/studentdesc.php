<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
?>
<main>
  <div class="container py-4">
    <header class="pb-3 mb-4 border-bottom">
        <span class="fs-4">የትእዛዝ ሙሉ መረጃ</span>
    </header>

    <div class="p-5 mb-4 bg-body-tertiary rounded-3">
      <div class="container-fluid py-5">
      	<div class="row">
      		<div class="col-md-4">
	      	<div class="card" style="width: 18rem;">
			  <img src="../assets/img/profiles.jpg" class="card-img-top" alt="...">
			  
			   <ul class="list-group">
				  <li class="list-group-item">የትእዛዝ ስም፡ አበበ ከበደ </li>
          <li class="list-group-item">የጨርቅ አይነት ፡ መደበኛ </li>
          <li class="list-group-item">የአንገት አይነት ፡ insert  </li>
				  <li class="list-group-item">ማስረከቢያ ቀን ፡ 18/02/1999  </li>
				</ul>
			</div>
		</div>
		<div class="col-md-8">
        <table class="table table-bordered ">
  <thead>
    <tr>
              <th scope="col">ተራ ቁጥር</th>
              <th scope="col">የጀርባ ጽሁፍ</th>
              <th scope="col">ቁጥር</th>
              <th scope="col">ሳይዝ</th>
              <th scope="col">ምርመራ</th>
            </tr>
  </thead>
  <tbody">
    <tr>
      
      <th scope="row">1</th>
      <td>John</td>
      <td>3</td>
      <td>xl</td>
    </tr>
    
    <tr>
      
      <th scope="row">2</th>
      <td>dagi</td>
      <td>4</td>
      <td>xxl</td>
    </tr>
    <tr>
      <th scope="row">3</th>
      <td>John</td>
      <td>Doe</td>
      <td>xxxl</td>
    </tr>
    <tr>
      
      <th scope="row">4</th>
      <td>John</td>
      <td>3</td>
      <td>xl</td>
    </tr>
    
    <tr>
      
      <th scope="row">5</th>
      <td>dagi</td>
      <td>4</td>
      <td>xxl</td>
    </tr>
    <tr>
      <th scope="row">6</th>
      <td>John</td>
      <td>Doe</td>
      <td>xxxl</td>
    </tr>
    <tr>
      
      <th scope="row">7</th>
      <td>John</td>
      <td>3</td>
      <td>xl</td>
    </tr>
    
    <tr>
      
      <th scope="row">8</th>
      <td>dagi</td>
      <td>4</td>
      <td>xxl</td>
    </tr>
    <tr>
      <th scope="row">9</th>
      <td>John</td>
      <td>Doe</td>
      <td>xxxl</td>
    </tr>
    <tr>
      
      <th scope="row">10</th>
      <td>John</td>
      <td>3</td>
      <td>xl</td>
    </tr>
    
    <tr>
      
      <th scope="row">11</th>
      <td>dagi</td>
      <td>4</td>
      <td>xxl</td>
    </tr>
    <tr>
      <th scope="row">12</th>
      <td>John</td>
      <td>Doe</td>
      <td>xxxl</td>
    </tr>
  </tbody>
</table>
      </div>
      </div>
    </div>

    <div class="row align-items-md-stretch">
      <div class="col-md-6">
        <div class="h-100 p-5 text-bg-dark rounded-3">
          <h2>ተጨማሪ መረጃዎች</h2>
          <p>ከዚህ በፊት ያሰሩ ሰዎች ስለሆነ ባሰሩት ዲዛይን እና የጨርቅ አይነት እንዲሰራላቸው ይፈልጋሉ.</p>
        </div>
      </div>
      <div class="col-md-6">
        <div class="h-100 p-5 bg-body-tertiary border rounded-3">
          <h2>የሳይዝ ስብጥር</h2>
           <ul class="list-group">
          <li class="list-group-item">xl፡ 3 </li>
          <li class="list-group-item">xxl ፡ 2 </li>
          <li class="list-group-item">xxxl ፡ 5  </li>
          <li class="list-group-item">large ፡ 8  </li>
        </ul>>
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