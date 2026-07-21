<?php
$lines = file(__DIR__ . '/../public/includes/generic.inc.php');
$balance = 0;
foreach($lines as $i=>$ln){
    $balance += substr_count($ln,'{');
    $balance -= substr_count($ln,'}');
    if($balance < 0){
        echo "Negative balance at line " . ($i+1) . "\n";
        exit;
    }
}
if($balance > 0){
    echo "Final positive balance: $balance, scanning backwards to find last unmatched opening...\n";
    $bal = 0;
    for($i=count($lines)-1;$i>=0;$i--){
        $bal += substr_count($lines[$i],'}');
        $bal -= substr_count($lines[$i],'{');
        if($bal>0){
            echo "Unmatched opening likely at line " . ($i+1) . "\n"; break;
        }
    }
} else {
    echo "Balanced\n";
}
?>
