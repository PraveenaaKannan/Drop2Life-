import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:http/http.dart' as http;
import 'dashboard_registered.dart';
import 'dart:convert';

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _streetController = TextEditingController();
  final _subLocalityController = TextEditingController();
  final _districtController = TextEditingController();
  final _panchayatController = TextEditingController();
  final _passwordController = TextEditingController();

  bool _obscurePassword = true;
  File? _profileImage;

  Future pickImage(ImageSource source) async {
    final picker = ImagePicker();
    final pickedFile = await picker.pickImage(source: source, imageQuality: 70);
    if (pickedFile != null) {
      setState(() => _profileImage = File(pickedFile.path));
    }
  }

  Future registerUser() async {
    if (!_formKey.currentState!.validate()) return;

    var request = http.MultipartRequest(
        'POST', Uri.parse('http://10.144.16.64/drop2life/user_register.php'));
    request.fields['name'] = _nameController.text;
    request.fields['email'] = _emailController.text;
    request.fields['street'] = _streetController.text;
    request.fields['sub_locality'] = _subLocalityController.text;
    request.fields['district'] = _districtController.text;
    request.fields['panchayat'] = _panchayatController.text;
    request.fields['password'] = _passwordController.text;

    if (_profileImage != null) {
      request.files.add(
          await http.MultipartFile.fromPath('profile_image', _profileImage!.path));
    }

    var response = await request.send();
    var respStr = await response.stream.bytesToString();
    var jsonResp = json.decode(respStr);

    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(jsonResp['message'])));

    if (jsonResp['status'] == 'success') {
      Navigator.pushReplacement(
        context,
        MaterialPageRoute(
            builder: (context) => DashboardScreen(
                userName: _nameController.text,
                userEmail: _emailController.text)),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.blue[50],
      body: SafeArea(
        child: SingleChildScrollView(
          padding: EdgeInsets.all(16),
          child: Column(
            children: [
              // Header with Back button, logo, and title
              Row(
                children: [
                  IconButton(
                    icon: Icon(Icons.arrow_back, color: Colors.blue[800]),
                    onPressed: () => Navigator.pop(context),
                  ),
                  Expanded(
                    child: Column(
                      children: [
                        Image.asset(
                          "assets/logo.png", // replace with your logo path
                          height: 60,
                        ),
                        SizedBox(height: 5),
                        Text(
                          "Register Page",
                          style: TextStyle(
                              fontSize: 22,
                              fontWeight: FontWeight.bold,
                              color: Colors.blue[800]),
                        ),
                      ],
                    ),
                  ),
                  SizedBox(width: 48),
                ],
              ),
              SizedBox(height: 20),

              // Form Card
              Card(
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(20)),
                elevation: 8,
                child: Padding(
                  padding: const EdgeInsets.all(20),
                  child: Form(
                    key: _formKey,
                    child: Column(
                      children: [
                        // Profile Picker
                        GestureDetector(
                          onTap: () {
                            showModalBottomSheet(
                                context: context,
                                builder: (_) {
                                  return SafeArea(
                                    child: Wrap(
                                      children: [
                                        ListTile(
                                          leading: Icon(Icons.camera),
                                          title: Text("Take Photo"),
                                          onTap: () {
                                            Navigator.pop(context);
                                            pickImage(ImageSource.camera);
                                          },
                                        ),
                                        ListTile(
                                          leading: Icon(Icons.photo_library),
                                          title: Text("Choose from Gallery"),
                                          onTap: () {
                                            Navigator.pop(context);
                                            pickImage(ImageSource.gallery);
                                          },
                                        ),
                                      ],
                                    ),
                                  );
                                });
                          },
                          child: CircleAvatar(
                            radius: 50,
                            backgroundColor: Colors.blue[100],
                            backgroundImage:
                            _profileImage != null ? FileImage(_profileImage!) : null,
                            child: _profileImage == null
                                ? Icon(Icons.person, size: 50, color: Colors.blue[700])
                                : null,
                          ),
                        ),
                        SizedBox(height: 20),

                        // Mandatory Fields
                        _buildTextField(_nameController, "Name", Icons.person),
                        SizedBox(height: 12),
                        _buildTextField(_emailController, "Email", Icons.email),
                        SizedBox(height: 12),
                        _buildTextField(_streetController, "Street", Icons.location_city),
                        SizedBox(height: 12),
                        _buildTextField(_subLocalityController, "Sub-locality", Icons.map),
                        SizedBox(height: 12),
                        _buildTextField(_districtController, "District", Icons.location_on),
                        SizedBox(height: 12),

                        // Optional Panchayat Field
                        TextFormField(
                          controller: _panchayatController,
                          decoration: InputDecoration(
                            prefixIcon: Icon(Icons.account_balance),
                            labelText: "Panchayat (Optional)",
                            border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12)),
                            filled: true,
                            fillColor: Colors.blue[50],
                          ),
                        ),
                        SizedBox(height: 12),

                        // Password
                        TextFormField(
                          controller: _passwordController,
                          obscureText: _obscurePassword,
                          decoration: InputDecoration(
                            prefixIcon: Icon(Icons.lock),
                            labelText: "Password",
                            border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12)),
                            suffixIcon: IconButton(
                              icon: Icon(_obscurePassword
                                  ? Icons.visibility
                                  : Icons.visibility_off),
                              onPressed: () {
                                setState(() =>
                                _obscurePassword = !_obscurePassword);
                              },
                            ),
                            filled: true,
                            fillColor: Colors.blue[50],
                          ),
                          validator: (val) =>
                          val!.isEmpty ? "Enter password" : null,
                        ),
                        SizedBox(height: 25),

                        // Register Button
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton(
                            style: ElevatedButton.styleFrom(
                              padding: EdgeInsets.symmetric(vertical: 15),
                              shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12)),
                              backgroundColor: Colors.blue,
                            ),
                            onPressed: registerUser,
                            child: Text(
                              "Register",
                              style: TextStyle(
                                  fontSize: 18, fontWeight: FontWeight.bold),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              SizedBox(height: 20),

              // Already have an account
              Text(
                "Already have an account? Login",
                style: TextStyle(
                    color: Colors.blue[800], fontWeight: FontWeight.bold),
              )
            ],
          ),
        ),
      ),
    );
  }

  // Helper for mandatory text fields
  Widget _buildTextField(
      TextEditingController controller, String label, IconData icon) {
    return TextFormField(
      controller: controller,
      decoration: InputDecoration(
        prefixIcon: Icon(icon),
        labelText: label,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
        filled: true,
        fillColor: Colors.blue[50],
      ),
      validator: (val) => val!.isEmpty ? "Enter $label" : null,
    );
  }
}
