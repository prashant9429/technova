$phone=$_POST['phone'];
$email=$_POST['email'];
$name=$_POST['fullname'];

mail($email,"TechNova Confirmation",
"Hello $name, We received your message. We will contact you shortly.");

$wa="https://wa.me/91$phone?text=Hello%20$name,%20Thank%20you%20for%20contacting%20TechNova.";

echo "<script>
window.open('$wa','_blank');
window.location='contact.html';
</script>";
