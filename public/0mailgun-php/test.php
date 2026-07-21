<?php
require 'vendor/autoload.php';
//use Mailgun\Mailgun;


# First, instantiate the SDK with your API credentials and define your domain. 
$mg = new Mailgun("YOUR_MAILGUN_API_KEY");
$domain = "https://api.mailgun.net/v3/sandboxe6229ce2292f4ef6b22bc612f303f55b.mailgun.org";

# Now, compose and send your message.
$mg->sendMessage($domain, array('from'    => 'bob@example.com', 
                                'to'      => 'devesh@teaminertia.com', 
                                'subject' => 'The PHP SDK is awesome!', 
                                'text'    => 'It is so simple to send a message.'));
?>