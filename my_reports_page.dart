import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:geolocator/geolocator.dart';
import 'package:geocoding/geocoding.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';

import 'my_complaints.dart';

class ReportComplaintPage extends StatefulWidget {
  final String userEmail;
  const ReportComplaintPage({super.key, required this.userEmail});

  @override
  State<ReportComplaintPage> createState() => _ReportComplaintPageState();
}

class _ReportComplaintPageState extends State<ReportComplaintPage> {
  final _formKey = GlobalKey<FormState>();
  final TextEditingController _throughfareController = TextEditingController();
  final TextEditingController _subLocalityController = TextEditingController();
  final TextEditingController _districtController = TextEditingController();
  final TextEditingController _descriptionController = TextEditingController();

  String complaintType = "Leakage";
  File? _mediaFile;
  bool _isSubmitting = false;
  double latitude = 0.0, longitude = 0.0;
  bool isLoadingLocation = false;

  final List<String> complaintTypes = [
    "Leakage",
    "Damaged Pipe/Tank",
    "Irregular Water Supply Timing",
    "Poor Water Quality"
  ];

  @override
  void initState() {
    super.initState();
    _getCurrentLocation();
  }

  Future<void> _getCurrentLocation() async {
    try {
      setState(() => isLoadingLocation = true);

      bool serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) return;

      LocationPermission permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
        if (permission == LocationPermission.denied) return;
      }

      Position position = await Geolocator.getCurrentPosition(
          desiredAccuracy: LocationAccuracy.high);
      latitude = position.latitude;
      longitude = position.longitude;

      List<Placemark> placemarks =
      await placemarkFromCoordinates(latitude, longitude);
      if (placemarks.isNotEmpty) {
        Placemark place = placemarks.first;
        _throughfareController.text = place.thoroughfare ?? '';
        _subLocalityController.text = place.subLocality ?? '';
        _districtController.text = place.locality ?? '';
      }

      setState(() => isLoadingLocation = false);
    } catch (e) {
      setState(() => isLoadingLocation = false);
      ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text("Error getting location: $e")));
    }
  }

  Future<void> _pickMedia() async {
    final picker = ImagePicker();
    final picked =
    await picker.pickImage(source: ImageSource.camera, imageQuality: 70);
    if (picked != null) setState(() => _mediaFile = File(picked.path));
  }

  Future<void> _submitComplaint() async {
    if (!_formKey.currentState!.validate()) return;
    if (_mediaFile == null) {
      ScaffoldMessenger.of(context)
          .showSnackBar(const SnackBar(content: Text("Please capture a photo")));
      return;
    }

    setState(() => _isSubmitting = true);

    String ticketNo = "TCKT-${DateTime.now().millisecondsSinceEpoch}";
    var request = http.MultipartRequest(
      "POST",
      Uri.parse("http://10.144.16.64/drop2life/report_complaint.php"),
    );

    // Required fields for PHP endpoint
    request.fields['ticket_id'] = ticketNo;
    request.fields['email'] = widget.userEmail;
    request.fields['type'] = complaintType; // matches PHP
    request.fields['throughfare'] = _throughfareController.text;
    request.fields['sub_locality'] = _subLocalityController.text;
    request.fields['district'] = _districtController.text;
    request.fields['description'] = _descriptionController.text;
    request.fields['status'] = "Pending";
    request.fields['latitude'] = latitude.toString();
    request.fields['longitude'] = longitude.toString();

    request.files.add(
        await http.MultipartFile.fromPath('media_file', _mediaFile!.path));

    try {
      var response = await request.send();
      var respStr = await response.stream.bytesToString();
      var jsonResp = jsonDecode(respStr);

      if (jsonResp['status'] == 'success') {
        int existingCount = jsonResp['existing_complaints'] ?? 0;

        showDialog(
          context: context,
          builder: (context) => AlertDialog(
            title: const Text("Report Submitted",
                style: TextStyle(color: Colors.green)),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                GestureDetector(
                  onTap: () {
                    Navigator.pop(context);
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) =>
                            MyComplaintsPage(userEmail: widget.userEmail),
                      ),
                    );
                  },
                  child: Text(
                    "Ticket ID: $ticketNo",
                    style: const TextStyle(
                        color: Colors.blue,
                        decoration: TextDecoration.underline),
                  ),
                ),
                const SizedBox(height: 10),
                Text("Existing complaints for this street: $existingCount"),
              ],
            ),
            actions: [
              TextButton(
                onPressed: () {
                  Navigator.pop(context);
                  Navigator.pop(context); // back to dashboard
                },
                child: const Text("OK"),
              ),
            ],
          ),
        );

        // Reset form
        setState(() {
          complaintType = "Leakage";
          _mediaFile = null;
          _throughfareController.clear();
          _subLocalityController.clear();
          _districtController.clear();
          _descriptionController.clear();
        });
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text("Error: ${jsonResp['message']}")),
        );
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text("Network error: $e")),
      );
    }

    setState(() => _isSubmitting = false);
  }

  InputDecoration _inputDecoration(String label) {
    return InputDecoration(
      labelText: label,
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
      filled: true,
      fillColor: Colors.blue.shade50,
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar:
      AppBar(title: const Text("Report Complaint"), backgroundColor: Colors.blue[800]),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            isLoadingLocation
                ? const Center(child: CircularProgressIndicator())
                : TextFormField(
              controller: _throughfareController,
              decoration: _inputDecoration("Throughfare / Street"),
              validator: (val) =>
              val!.isEmpty ? "Enter throughfare/street" : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _subLocalityController,
              decoration: _inputDecoration("Sub-locality"),
              validator: (val) => val!.isEmpty ? "Enter sub-locality" : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _districtController,
              decoration: _inputDecoration("District / Ward"),
              validator: (val) => val!.isEmpty ? "Enter district" : null,
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              value: complaintType,
              decoration: _inputDecoration("Complaint Type"),
              items: complaintTypes
                  .map((e) => DropdownMenuItem(value: e, child: Text(e)))
                  .toList(),
              onChanged: (val) => setState(() => complaintType = val!),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _descriptionController,
              maxLines: 3,
              decoration: _inputDecoration("Description"),
              validator: (val) => val!.isEmpty ? "Enter description" : null,
            ),
            const SizedBox(height: 15),
            ElevatedButton.icon(
              onPressed: _pickMedia,
              icon: const Icon(Icons.camera_alt),
              label: const Text("Capture Photo"),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.blue[600],
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12)),
              ),
            ),
            if (_mediaFile != null)
              Padding(
                padding: const EdgeInsets.all(8),
                child: Image.file(_mediaFile!, height: 150),
              ),
            const SizedBox(height: 20),
            SizedBox(
              height: 50,
              child: ElevatedButton.icon(
                onPressed: _isSubmitting ? null : _submitComplaint,
                icon: const Icon(Icons.send),
                label: _isSubmitting
                    ? const CircularProgressIndicator(color: Colors.white)
                    : const Text("Submit Complaint",
                    style:
                    TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                style: ElevatedButton.styleFrom(
                  backgroundColor: Colors.blue[800],
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
