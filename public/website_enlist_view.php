<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'WEB ENLIST DISPLAY';
$MEMORY_TAG = 'WEB ENLIST DISPLAY';

$disp_url = "website_enlist_disp.php";
$edit_url = "website_enlist_view.php";
if (isset($_GET["id"])) $txtid = $_GET["id"];

$PROP_CLASS_ARR = GetXArrFromYID("SELECT iPropClassID, vName FROM gen_propclass", "3");
$PROP_NAME_ARR = GetXArrFromYID("SELECT iPropertyID, vName FROM property_website_details", "3");

$q = "select * from website_enlist_property WHERE iWEPID =$txtid";

$r = sql_get_data(sql_query($q, 'WE_E.60'));  
$enq = $r[0];

//DFA($enq);
if (!(empty($enq))) {
    $dtadded = $enq->dtAdded;

    $name = db_output2($enq->vOwnerName);
    $company_name = db_output2($enq->vOwnerCompany);
    $email = db_output2($enq->vEmailID);
    $mobile = db_output2($enq->vPhoneNo);
    $nationality = db_output2($enq->vNationality);
    $owner_address = db_output2($enq->vOwnerAddress);
    $prop_class_id = db_output2($enq->iPropClassID);
    $prop_loc = db_output2($enq->vPropLocation);
    $area = db_output2($enq->iArea);
    $area_buildup = db_output2($enq->iAreaBuiltUp);
    $legal_status_id = db_output2($enq->iLegalStatus);
    // $price = db_output2($enq->iPrice);
    // if (substr($price, -1) === "0") {
    //     $price = rtrim($price, "0");
    // }
   // $price .= " Cr";
    $price = !empty($enq->iPrice) ? rtrim(rtrim(db_output2($enq->iPrice), '0'), '.') . ' Cr' : '';
   
    $desc = db_output2($enq->vDesc);
    $date_added = db_output2($enq->dtAdded);
    $status = db_output2($enq->cStatus);

    $AMENITY_ARR = GetXArrFromYID("SELECT iAmenityID, vTitle FROM gen_amenities WHERE cStatus='A'", 3);       
    $legal_status = isset($LEGAL_STATUS_ARR[$legal_status_id]) ? $LEGAL_STATUS_ARR[intval($legal_status_id)] : "";               
    $prop_class=isset($PROP_CLASS_ARR[$prop_class_id]) ? $PROP_CLASS_ARR[intval($prop_class_id)] : "";
    $amenityQuery = "SELECT iAmenityID FROM website_enlist_property_aminities WHERE iWEPID = $txtid";
    $amenityResult = sql_get_data(sql_query($amenityQuery, 'GL_E_AMENITIES'));
    $amenities = [];
    if (!empty($amenityResult)) {
        foreach ($amenityResult as $amenity) {
            if (isset($AMENITY_ARR[$amenity->iAmenityID])) {
                $amenities[] = $AMENITY_ARR[$amenity->iAmenityID];
            }
        }
    }
    $amenitiesString = implode(', ', $amenities);
}
?>
<?php include_once("load.header.php"); ?>
<h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
    <div class="pull-right"> </div>
</h3>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>

<div class="content-panel">
    <div class="row">
        <div class="col-md-9">
            <table class="table table-striped table-hover">
                <tbody>
                    <!-- Owner's Details Section -->
                    <tr>
                        <td colspan="2" align="center"><strong>Owner's Details</strong></td>
                    </tr>
                    <tr>
                        <td width="17%" align="right"><strong>Request Date:</strong></td>
                        <td><?php echo FormatDate($dtadded, "B"); ?> </td>
                    </tr>
                    <?php if (!empty($name)) { ?>
                        <tr>
                            <td align="right"><strong>Owner's Name:</strong></td>
                            <td><?php echo $name; ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($company_name) { ?>
                        <tr>
                            <td align="right"><strong>Owner's Company Name:</strong></td>
                            <td><?php echo $company_name; ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($owner_address) { ?>
                        <tr>
                            <td align="right"><strong>Owner's Address:</strong></td>
                            <td><?php echo $owner_address; ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($nationality) { ?>
                        <tr>
                            <td align="right"><strong>Nationality:</strong></td>
                            <td><?php echo $nationality; ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($email) { ?>
                        <tr>
                            <td align="right"><strong>Email:</strong></td>
                            <td><?php echo $email; ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($mobile) { ?>
                        <tr>
                            <td align="right"><strong>Mobile:</strong></td>
                            <td><?php echo $mobile; ?></td>
                        </tr>
                    <?php } ?>

                    <!-- Property Details Section -->
                    <tr>
                        <td colspan="2" align="center"><strong>Property Details</strong></td>
                    </tr>
                    <?php if ($prop_class) { ?>
                        <tr>
                            <td align="right"><strong>Type:</strong></td>
                            <td><?php echo $prop_class; ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($prop_loc) { ?>
                        <tr>
                            <td align="right"><strong>Property Location:</strong></td>
                            <td><?php echo $prop_loc; ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($area) { ?>
                        <tr>
                            <td align="right"><strong>Area:</strong></td>
                            <td><span class=""><?php echo $area ?> m<sup>2</sup></span></td>
                        </tr>
                    <?php } ?>
                    <?php if ($area_buildup) { ?>
                        <tr>
                            <td align="right"><strong>Build Up Area:</strong></td>
                            <td><span class=""><?php echo $area_buildup ?> m<sup>2</sup></span></td>
                        </tr>
                    <?php } ?>
                    <?php if ($legal_status) { ?>
                        <tr>
                            <td align="right"><strong>Legal Status:</strong></td>
                            <td><?php echo $legal_status; ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($price) { ?>
                        <tr>
                            <td align="right"><strong>Price:</strong></td>
                            <td><?php echo $price; ?></td>
                        </tr>
                    <?php } ?>
                   
                    <?php if ($amenitiesString) { ?>
                        <tr>
                            <td align="right"><strong>Amenities:</strong></td>
                            <td><?php echo $amenitiesString; ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($desc) { ?>
                        <tr>
                            <td align="right"><strong>Description:</strong></td>
                            <td><?php echo $desc; ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        
        </div>
       
       
        <div class="col-md-12">
        <div class="col-sm-2">
                <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
            </div>
            </div>
    </div>

</div>

<?php include_once("load.footer.php"); ?>