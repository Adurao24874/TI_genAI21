<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Website Tab';
$MEMORY_TAG = 'Website Tab';
$edit_url = 'website_details_tab.php';

$AMENITY_ARR = GetXARRFromYID("SELECT iAmenityID, vTitle FROM gen_amenities WHERE cStatus='A'", 3);
$PROPCLASS_ARR = GetXARRFromYID("SELECT iPropClassID, vName FROM gen_propclass WHERE cWebsiteDisplay='Y' AND cStatus='A' ORDER BY iRank", 3);
$valid_modes = array("A", "I", "E", "U", "D");

$mode = isset($_GET['mode']) ? $_GET['mode'] : 'A';

$txtpropertyID = isset($_GET['id']) ? $_GET['id'] : '';
$chkamenity = []; // Initialize an empty array for amenities
$chkpropclass = [];
// Check if property exists in either table
$prop_desc='';

// echo $prop_desc;
// exit;
if (!empty($txtpropertyID)) {

     $prop_desc=GetXFromYID("SELECT vOverview FROM property WHERE cStatus='A' AND iPropertyID = $txtpropertyID");
    $propertyExists = sql_query(
        "SELECT 1 FROM property_website_details 
         WHERE iPropertyID = $txtpropertyID
         UNION ALL
         SELECT 1 FROM property_amenities 
         WHERE iPropertyID = $txtpropertyID",
        'CHECK_EXIST'
    );

    if (sql_num_rows($propertyExists) > 0) {
        $mode = 'E';
    }
}


$txtwebprice = '';
$txtvideoLink = '';
$txtname='';
$txtfeature='';
$txturl=''; 
$txtdesc=$prop_desc; 
$txtmetatitle='';
$txtmetadesc='';   
$txtmetakeyword='';
$code_flag = '0';
if ($mode == 'A') {
   
    $txtpropwebsitedetailsID = '0';
    $rdpricedisplay = 'N';
    $rdstatus = 'A';
    $txtwebprice = '';
    $txtvideoLink = '';
    $txtname='';
    $txtfeature='';
    $txturl='';
    $txtdesc=$prop_desc; 
    $txtmetatitle='';
$txtmetadesc='';   
$txtmetakeyword='';
    $mode = "I";
    $form_mode='I';
}
if ($mode == 'I') {

    $txtpropertyID = db_input($_POST["txtpropertyID"]);
    $q = "SELECT * FROM property_website_details WHERE iPropertyID=$txtpropertyID";
    $r = sql_query($q, 'GL_E.43');
    $txtvideoLink = db_input($_POST['txtvideoLink']);
    if (preg_match('/^https:\/\/www\.youtube\.com\/embed\/([^?]+)/', $txtvideoLink, $matches)) {
        // Already an embedded link
        $embeddedLink = $txtvideoLink;
        //$isYouTube = 'Y';
      } elseif (
        preg_match('/youtube\.com\/watch\?v=([^&]+)/', $txtvideoLink, $matches) ||
        preg_match('/youtu\.be\/([^?]+)/', $txtvideoLink, $matches) ||
        preg_match('/youtube\.com\/live\/([^?]+)/', $txtvideoLink, $matches)
      ) {
        // Extract video ID and convert to embed URL
        $videoIDExtracted = $matches[1];
        $embeddedLink = "https://www.youtube.com/embed/" . $videoIDExtracted;
       // $isYouTube = 'Y';
      } else {
        // Not a YouTube link
        $embeddedLink = $txtvideoLink;
      //  $isYouTube = 'N';
      }


      $txturl = db_input($_POST['txturl']);
      $code_flag = IsUniqueEntry('iPropertyID', $txtpropertyID, 'vUrl', $txturl, 'property_website_details');
      if (!$code_flag)
        $txturl = SetCode($txturl, '0');
    // echo $code_flag;
    // exit;
      
    if (sql_num_rows($r)) {
        // Update property_website_details
        $rdpricedisplay = db_input($_POST['rdpricedisplay']);
        $txtfeature = db_input($_POST['txtfeature']);
        $txtname = db_input($_POST['txtname']);
         $txtdesc = db_input($_POST['txtdesc']);
        $txtmetatitle = db_input($_POST['txtmetatitle']);
        $txtmetadesc = db_input($_POST['txtmetadesc']);

        $txtmetakeyword = db_input($_POST['txtmetakeyword']);
       
        if ($rdpricedisplay == 'Y') {
            $txtwebprice = db_input($_POST['txtwebprice']);

        } else {
            $txtwebprice = 0.00;
        }
        $q = "UPDATE property_website_details 
                SET cShowPriceOnWebsite = '$rdpricedisplay', 
                    fWebsitePrice = '$txtwebprice',
                    vVideoLink='$embeddedLink',
                    vSpecialFeatures='$txtfeature',
                    vName='$txtname',
                     vDesc='$txtdesc',
                    vUrl='$txturl',
                    vMetaTitle='$txtmetatitle',
                    vMetaDesc='$txtmetadesc',
                    vMetaKeywords='$txtmetakeyword'
                WHERE iPropertyID = $txtpropertyID";

        $r = sql_query($q, 'UPDATE_PROPERTY_WEBSITE_DETAILS');
    } else {
        $txtpropwebsitedetailsID = NextID("iPropWebsiteDetailsID", "property_website_details");
        $rdpricedisplay = db_input($_POST["rdpricedisplay"]);
        $txtwebprice = !empty($_POST["txtwebprice"]) ? db_input($_POST["txtwebprice"]) : 0.00;
        $txtpropertyID = db_input($_POST["txtpropertyID"]);
        $txtvideoLink = db_input($_POST["txtvideoLink"]);
        $txtfeature = db_input($_POST['txtfeature']);
        $txtname = db_input($_POST['txtname']);
        $txtdesc = db_input($_POST['txtdesc']);
        $txturl = db_input($_POST['txturl']);

        $txtmetatitle = db_input($_POST['txtmetatitle']);
        $txtmetadesc = db_input($_POST['txtmetadesc']);
        $txtmetakeyword = db_input($_POST['txtmetakeyword']);
        if(empty($txturl))
        {
            $txturl = strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $txtname));
            $txturl = str_replace(' ', '-', $txtname);
            $txturl = $txtpropwebsitedetailsID . '-' . $txturl;
        }
       
        $q = "INSERT INTO property_website_details(iPropWebsiteDetailsID, iPropertyID, cShowPriceOnWebsite, fWebsitePrice, vVideoLink, vSpecialFeatures, vName,vUrl,vDesc,vMetaTitle,vMetaDesc,vMetaKeywords ,cStatus) 
              VALUES ($txtpropwebsitedetailsID, $txtpropertyID, '$rdpricedisplay', $txtwebprice,'$embeddedLink', '$txtfeature','$txtname','$txturl','$txtdesc','$txtmetatitle','$txtmetadesc','$txtmetakeyword','A')";

        $r = sql_query($q, 'W_I.40');
    }


} else if ($mode == 'E') {

    $form_mode='E';
    $q = "SELECT * FROM property_website_details WHERE iPropertyID=$txtpropertyID";
    $r = sql_query($q, 'GL_E.43');
   // $prop_desc=GetXFromYID("SELECT vOverview FROM property WHERE cStatus='A' AND iPropertyID = $txtpropertyID");

    if (sql_num_rows($r)){
       $o = sql_fetch_object($r);
        $txtpropwebsitedetailsID = $o->iPropWebsiteDetailsID;
        $rdpricedisplay = $o->cShowPriceOnWebsite;
        $txtwebprice = db_output2($o->fWebsitePrice);
        $txtvideoLink = db_output2($o->vVideoLink);
        $txtfeature = db_output2($o->vSpecialFeatures);
        $txtname = db_output2($o->vName);
        $txturl = db_output2($o->vUrl);
         $txtdesc = db_output2($o->vDesc);
         if(empty($txtdesc))
         {
            $txtdesc = $prop_desc;
         }
        $txtmetatitle = db_output2($o->vMetaTitle);
        $txtmetadesc = db_output2($o->vMetaDesc);
        $txtmetakeyword = db_output2($o->vMetaKeywords);
        $rdstatus = $o->cStatus;
    } else {
        $txtpropwebsitedetailsID = '0';
        $rdpricedisplay = 'N';
        $rdstatus = 'A';
    }

    // Fetch amenities for the property
    $amenityQuery = "SELECT iAmenityID FROM property_amenities WHERE iPropertyID = $txtpropertyID";
    $amenityResult = sql_query($amenityQuery, 'GL_E_AMENITIES');
    while ($amenity = sql_fetch_object($amenityResult)) {
        $chkamenity[] = $amenity->iAmenityID; // Add each amenity ID to the array
    }
    $propclassQuery = "SELECT iPropClassID FROM website_prop_class WHERE iPropertyID = $txtpropertyID";

    $propclassResult = sql_query($propclassQuery, 'GL_E_PROPCLASS');
 
    while ($propclass = sql_fetch_object($propclassResult)) {
        $chkpropclass[] = $propclass->iPropClassID;
    }
 }
$code_flag=1;

// Handle amenities and other operations
if ($mode == 'I') {
    $chkamenity = isset($_POST['chkamenity']) ? $_POST['chkamenity'] : [];
    $txtpropertyID = db_input($_POST["txtpropertyID"]);

    // Delete existing amenities for the property
    $q = "DELETE FROM property_amenities WHERE iPropertyID=$txtpropertyID";
    $r = sql_query($q, 'WA_E.238');

    if (!empty($chkamenity)) {
        $q_str = '';
        foreach ($chkamenity as $amenity_id) {
            $q_str .= ", ($txtpropertyID, $amenity_id)";
        }
        $q = "INSERT INTO property_amenities(iPropertyID, iAmenityID) VALUES " . substr($q_str, 1);
        $r = sql_query($q, 'WA_E.240');
    }

    $chkpropclass = isset($_POST['chkpropclass']) ? $_POST['chkpropclass'] : [];
    $txtpropertyID = db_input($_POST["txtpropertyID"]);

    // Delete existing amenities for the property
    $q = "DELETE FROM website_prop_class WHERE iPropertyID=$txtpropertyID";
    $r = sql_query($q, 'WA_E.238');

    if (!empty($chkpropclass)) {
        $q_str = '';
        foreach ($chkpropclass as $propclass_id) {
            $q_str .= ", ($txtpropertyID, $propclass_id)";
        }
        $q = "INSERT INTO  website_prop_class(iPropertyID, iPropClassID) VALUES " . substr($q_str, 1);
        $r = sql_query($q, 'WPC_E.240');
    }

    $_SESSION[PROJ_SESSION_ID]->success_info = "Website Details Successfully Updated";
    header("location: property_edit.php?mode=E&id=$txtpropertyID");
  //  header("location: property_edit.php?mode=E&id=$txtpropertyID#div_website_details");
    exit;
}

?>


<div class="form-panel">
    <div class="form">
        <form name="frm_website" id="frm_website" class="cmxform form-horizontal style-form"
            enctype="multipart/form-data" action="website_details_tab.php" method="post"
            onSubmit="return Validate(this);">
            <input type="hidden" name="add_mode" value="N" />
            <input type="hidden" name="mode" value="<?php echo $mode; ?>" />
            <input type="hidden" name="txtpropertyID" value="<?php echo $txtpropertyID; ?>">
            <input type="hidden" name="code_flag" id="code_flag" value="<?php echo $code_flag; ?>">
            <input type="hidden" name="form_mode" id="form_mode" value="<?php echo $form_mode; ?>">
            <!-- <input type="hidden" name="property_wesite_widget_property_id"
                value="<?php //echo $property_wesite_widget_property_id; ?>"> -->
            <!-- <input type="hidden" name="is_property_wesite_widget" value="<?php //echo $is_property_wesite_widget; ?>"> -->
            <input type="hidden" name="is_edit_save" value="1" />

            <div class="form-group">
                <label class="control-label col-lg-2 lbl_txt">Property Type:</label>
                <div class="col-lg-10">
                    <?php
                    $chkpropclass = array_map('strval', $chkpropclass); 
                    ?>
                    <?php 
                    echo FillCheckboxList($chkpropclass, 'chkpropclass[]', $PROPCLASS_ARR, '2'); ?>
                </div>
            </div>
            <div class="form-group">
                <label class="control-label col-lg-2 lbl_txt">Amenities:</label>
                <div class="col-lg-10">
                    <?php
                    $chkamenity = array_map('strval', $chkamenity); // Convert all values to strings
                     ?>
                    <?php //echo FillCheckboxList($chkamenity, 'chkamenity[]', $AMENITY_ARR); 
                    echo FillCheckboxList($chkamenity, 'chkamenity[]', $AMENITY_ARR, '2'); ?>
                </div>
            </div>

            <div class="form-group">
                <label for="rdpricedisplay" class="control-label col-lg-2 lbl_txt">Do you want to show the price on the
                    website?</label>
                <div class="col-lg-10">
                    <?php echo FillRadios($rdpricedisplay ?? 'N', 'rdpricedisplay', $WEB_DISPLAY, '', 'B'); ?>
                </div>
            </div>

            <!-- Price input field -->
            <div class="form-group" id="priceField" style="display: none;">
                <label for="txtwebprice" class="control-label col-lg-2 lbl_txt">Price you want to display on the
                    website: (Cr)</label>
                <div class="col-lg-4">
                    <input type="text" name="txtwebprice" id="txtwebprice" class="form-control"
                        placeholder="Enter price" value="<?php echo $txtwebprice; ?>">
                </div>
            </div>

            <div class="form-group row">
                <label for="txtvideoLink"  class="control-label col-lg-2 lbl_txt">Video Link</label>
                <div class="col-lg-4">
                    <input type="text" name="txtvideoLink" id="txtvideoLink" class="form-control"
                        placeholder="Enter YouTube Video Link" value="<?php echo $txtvideoLink ?>">
                </div>
            </div>
            <div class="form-group row">
                <label for="txtname" class="control-label col-lg-2 lbl_txt">Name</label>
                <div class="col-lg-4">
                    <input type="text" name="txtname" id="txtname" class="form-control"
                        placeholder="" value="<?php echo $txtname ?>" required>
                </div>
            </div>
            <div class="form-group row">
                <label for="txtfeature" class="control-label col-lg-2 lbl_txt">Special Features</label>
                <div class="col-lg-4">
                    <input type="text" name="txtfeature" id="txtfeature" class="form-control"
                        placeholder="" value="<?php echo $txtfeature ?>">
                </div>
            </div>
              <div class="form-group row">
                <label for="txtdesc" class="control-label col-lg-2 lbl_txt">Description</label>
                <div class="col-lg-4">
                    <textarea name="txtdesc" id="txtdesc" class="form-control" placeholder="" rows="6"><?php echo db_output2($txtdesc) ?></textarea>
                </div>
            </div>
            <div class="form-group row">
                <label for="txtfeature" class="control-label col-lg-2 lbl_txt">Url</label>
                <div class="col-lg-4">
                <input type="text" name="txturl" id="txturl" onKeyUp="IsCodeUnique(<?php echo $txtpropertyID; ?>, this, 'URL');" onBlur="IsCodeUnique(<?php echo $txtpropertyID; ?>, this, 'URL');"
                    class="form-control form-control-sm" value="<?php echo $txturl; ?>" >
                <div class="input-group-append">
                </div>
            </div>
            </div>
            <div class="form-group row">
                <label for="txtmetatitle" class="control-label col-lg-2 lbl_txt">Meta Title</label>
                <div class="col-lg-4">
                    <input type="text" name="txtmetatitle" id="txtmetatitle" class="form-control"
                        placeholder="" value="<?php echo $txtmetatitle ?>">
                </div>
            </div>
            <div class="form-group row">
                <label for="txtmetadesc" class="control-label col-lg-2 lbl_txt">Meta Desc</label>
                <div class="col-lg-4">
                    <input type="text" name="txtmetadesc" id="txtmetadesc" class="form-control"
                        placeholder="" value="<?php echo $txtmetadesc ?>">
                </div>
            </div>
            <div class="form-group row">
                <label for="txtmetakeyword" class="control-label col-lg-2 lbl_txt">Meta Keyword</label>
                <div class="col-lg-4">
                    <input type="text" name="txtmetakeyword" id="txtmetakeyword" class="form-control"
                        placeholder="" value="<?php echo $txtmetakeyword ?>">
                </div>
            </div>
           
            <div class="form-group">
                <div class="col-lg-10">
                    <button class="btn btn-theme" type="submit">Save</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include_once("load.footer.php"); ?>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const radios = document.getElementsByName('rdpricedisplay');
        const priceField = document.getElementById('priceField');

        function togglePriceField() {
            const selectedValue = Array.from(radios).find(radio => radio.checked)?.value;
            priceField.style.display = selectedValue === 'Y' ? 'block' : 'none';
        }

        radios.forEach(radio => radio.addEventListener('change', togglePriceField));
        togglePriceField(); // Initialize visibility
    });

</script>
<script type="text/javascript">
$(document).ready(function () {
    $("#frm_website").submit(function (event) {
        var ret = true;
        var err_arr = [];
        var err = 0;

        var txturl = $('#txturl');
        var code = $('#code_flag');
        var form_mode = $('#form_mode');
       // alert(code.val());
        //console.log("Code Flag Before Submission: " + code.val());

        if ($.trim(txturl.val()) == '') {
            ShowError(txturl, "Please enter URL");
            ret = false;
            err_arr[err] = txturl;
            err++;
        }

        // var urlValue = txturl.val().replace(/[^a-zA-Z0-9]/g, '-');
        // txturl.val(urlValue);

        if ((code.val() === '0' || ($.trim(txturl) === '') )) {
            //alert(code.val());
            alert("URL already taken, Please select another URL");
            //ShowError(txturl, "URL already taken, Please select another URL");
            ret = false;
          
            err_arr[err] = txturl;
            err++;
        } else {
            HideError(txturl);
        }

        if (err > 0) {
            err_arr[0].focus();
            //console.log("Validation Failed! Stopping Form Submission.");
            event.preventDefault();  // Prevent form submission
            return false;
        }

       // console.log("Form Submitting...");
        return ret;
    });
});

  </script>
