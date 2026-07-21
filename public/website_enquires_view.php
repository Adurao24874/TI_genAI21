<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'WEB ENQUIRY';
$MEMORY_TAG = 'WEB ENQUIRIES';

$disp_url = "website_enquires_disp.php";
if (isset($_GET["id"])) $txtid = $_GET["id"];

$LOCATION_ARR = GetXArrFromYID("SELECT iLocID, vName FROM gen_location", "3");
$PROP_CLASS_ARR = GetXArrFromYID("SELECT iPropClassID, vName FROM gen_propclass", "3");
$PROP_NAME_ARR = GetXArrFromYID("SELECT iPropertyID, vName FROM property_website_details", "3");
$q = "select * from website_enquires WHERE iWebsiteEnquiresID =$txtid";

$r = sql_get_data(sql_query($q, 'WE_E.60'));
$enq = $r[0];

//DFA($enq);
if (!(empty($enq))) {
    $dtadded = $enq->dtAdded;

    $name = $enq->vName;
    $email = $enq->vEmail;
    $mobile = $enq->vMobile;
    $location = $enq->vLocation;
    $note = $enq->vNote;
    $status = $enq->cStatus;
    $status = (($status == 'Y') ? 'Lead' : 'New Request');
    $prop_id = $enq->iPropertyID;
    if (!empty($prop_id)) {
       
$property_arr=sql_get_data(sql_query("SELECT cCode, iPropClassID,iLocID FROM property WHERE iPropertyID=$prop_id",'we_e.60'));
$property_arr=$property_arr[0];
$prop_code=$property_arr->cCode;
$location_name = isset($LOCATION_ARR[$property_arr->iLocID]) ? $LOCATION_ARR[intval($property_arr->iLocID)] : "";               
$prop_class=isset($PROP_CLASS_ARR[$property_arr->iPropClassID]) ? $PROP_CLASS_ARR[intval($property_arr->iPropClassID)] : "";
$prop_name=isset($PROP_NAME_ARR[$prop_id]) ? $PROP_NAME_ARR[intval($prop_id)] : "";

$propImg=GetXFromYID("SELECT vPic FROM property_pics WHERE iPropertyID=$prop_id AND isFeatured='Y' AND cWebsiteDisplay='Y' AND cStatus='A' ");
if (!empty($propImg)) {
    if (!empty($propImg) && StoreFileExist('PROPERTY_PIC', $propImg)) {
        list($FilePath, $FileSize, $FileType) = StoreFilePath('PROPERTY_PIC', $propImg);
        $imageView = $FilePath;
    }
} }
}

?>
<?php include_once("load.header.php"); ?>
<h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
    <div class="pull-right"> </div>
</h3>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>

<div class="content-panel">
    <div class="row">
        <div class="col-md-6">
            <table class="table table-striped table-hover">
                <tbody>
                    <tr>
                        <td width="17%" align="right"><strong>Request Date:</strong></td>
                        <td><?php echo FormatDate($dtadded, "B");; ?> </td>
                    </tr>
                    <?php
                    if (!empty($name)) {
                    ?>
                        <tr>
                            <td align="right"><strong>Name :</strong></td>
                            <td><?php echo $name; ?></td>
                        </tr>
                    <?php
                    }

                    if ($email) {
                    ?> <tr>
                            <td align="right"><strong>Email :</strong></td>
                            <td><?php echo $email; ?></td>
                        </tr>
                    <?php
                    }

                    if ($mobile) {
                    ?>
                        <tr>
                            <td align="right"><strong>Mobile :</strong></td>
                            <td><?php echo $mobile; ?></td>
                        </tr>
                    <?php
                    }

                    if ($location) {
                    ?>
                        <tr>
                            <td align="right"><strong>Location</strong></td>
                            <td><?php echo $location; ?></td>
                        </tr>
                    <?php
                    }

                    if ($note) {
                    ?>
                        <tr>
                            <td align="right"><strong>Notes :</strong></td>
                            <td><?php echo $note; ?></td>
                        </tr>
                    <?php
                    }

                    if ($prop_name) {
                    ?>
                        <tr>
                            <td align="right"><strong>Property Code :</strong></td>
                            <td><a href="property_edit.php?mode=E&id=<?php echo $prop_id; ?>"><?php echo $prop_name; ?></a></td>
                            <!-- <td><?php //echo $prop_name; 
                                        ?></td> -->
                        </tr>
                    <?php
                    }
                    if ($status) {
                    ?>
                        <tr>
                            <td align="right"><strong>Status :</strong></td>
                            <td><?php echo $status; ?></td>
                        </tr>
                    <?php
                    }
                    ?>
                </tbody>
            </table>
            <div class="col-sm-2 pull-right">
                <button class="btn btn" type="button" id="convertButton">Convert to Contact</button>
            </div>
            
            <script>
                document.getElementById('convertButton').addEventListener('click', function() {
                    const requestData = {
                        client_name: <?php echo json_encode($name); ?>,
                        client_email: <?php echo json_encode($email); ?>,
                        client_mobile: <?php echo json_encode($mobile); ?>,
                        client_location: <?php echo json_encode($location); ?>,
                        note: <?php echo json_encode($note); ?>,
                    };
//alert(JSON.stringify(requestData));
                    fetch('_ajax_convert_to_contact.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(requestData)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {

                            alert('Data successfully sent and stored!');
                            location.reload();
                        } else {
                            alert('Failed to send data: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred while sending data.');
                    });
                });
                
            </script>
            <script>
document.addEventListener('DOMContentLoaded', function () {
    const checkData = {
        email: <?php echo json_encode($email); ?>,
        mobile: <?php echo json_encode($mobile); ?>
    };

    fetch('_ajax_check_client_exists.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(checkData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.exists) {
            const btn = document.getElementById('convertButton');
            btn.disabled = true;
            btn.textContent = 'Already Converted';
            btn.classList.add('btn-secondary');
        }
    })
    .catch(error => {
        console.error('Error checking client:', error);
    });
});
</script>

        </div>
        <div class="col-md-6">
            <?php if (!empty($prop_code)) { ?>
            <div class="card" style="width: 400px;">
            <?php if (!empty($propImg)) { ?>
                <img src="<?php echo $imageView; ?>" class="card-img-top" alt="Property Picture" style="max-width: 400px; height: 250px;">
            <?php } ?>
            <div class="card-body">
                <h5 class="card-title"><?php echo $prop_name; ?></h5>
                <p class="card-text">
                <?php if (!empty($location_name)) { ?>
                    <strong>Location:</strong> <?php echo $location_name; ?><br>
                <?php } ?>
                <?php if (!empty($prop_class)) { ?>
                    <strong>Property Class:</strong> <?php echo $prop_class; ?><br>
                <?php } ?>
                </p>
            </div>
            </div>
            <?php } ?>
        </div>
        <!-- <div class="col-md-12">
            <div class="col-sm-2 pull-left">
                <button class="btn btn" type="button">Convert</button>
            </div>
            </div> -->
        <div class="col-md-12">
        <div class="col-sm-2">
                <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
            </div>
            </div>
    </div>

</div>

<?php include_once("load.footer.php"); ?>