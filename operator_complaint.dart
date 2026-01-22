import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:geolocator/geolocator.dart';
import 'package:geocoding/geocoding.dart';
import 'package:http/http.dart' as http;

class RaiseComplaintScreen extends StatefulWidget {
  final String operatorName;
  final String operatorEmail;

  const RaiseComplaintScreen({
    super.key,
    required this.operatorName,
    required this.operatorEmail,
  });

  @override
  State<RaiseComplaintScreen> createState() => _RaiseComplaintScreenState();
}

class _RaiseComplaintScreenState extends State<RaiseComplaintScreen> {
  final _formKey = GlobalKey<FormState>();
  final _descriptionController = TextEditingController();
  final _streetController = TextEditingController();
  final _subLocalityController = TextEditingController();
  final _districtController = TextEditingController();

  String? _issueType;
  File? _mediaFile;
  bool _isSubmitting = false;

  final picker = ImagePicker();

  // Pick photo or video
  Future<void> _pickMedia({required bool isVideo}) async {
    final pickedFile = await picker.pickImage(
        source: ImageSource.camera,
        maxHeight: 1080,
        maxWidth: 1920,
        imageQuality: 80);
    if (pickedFile != null) {
      setState(() => _mediaFile = File(pickedFile.path));
    }
  }

  // Get current location
  Future<void> _getCurrentLocation() async {
    bool serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text("Location services are disabled.")),
      );
      return;
    }

    LocationPermission permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
      if (permission == LocationPermission.denied) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text("Location permission denied.")),
        );
        return;
      }
    }

    Position position = await Geolocator.getCurrentPosition(
        desiredAccuracy: LocationAccuracy.high);

    List<Placemark> placemarks =
    await placemarkFromCoordinates(position.latitude, position.longitude);

    if (placemarks.isNotEmpty) {
      final place = placemarks.first;
      setState(() {
        _streetController.text = place.street ?? '';
        _subLocalityController.text = place.subLocality ?? '';
        _districtController.text = place.locality ?? '';
      });
    }
  }

  // Submit complaint
  Future<void> _submitComplaint() async {
    if (!_formKey.currentState!.validate()) return;

    if (_issueType == null) {
      ScaffoldMessenger.of(context)
          .showSnackBar(const SnackBar(content: Text("Select issue type")));
      return;
    }

    setState(() => _isSubmitting = true);

    try {
      var request = http.MultipartRequest(
        'POST',
        Uri.parse('http://10.0.252.205/drop2life/save_complaint.php'),
      );

      request.fields['operator_name'] = widget.operatorName;
      request.fields['operator_email'] = widget.operatorEmail;
      request.fields['issue_type'] = _issueType!;
      request.fields['description'] = _descriptionController.text.trim();
      request.fields['street'] = _streetController.text.trim();
      request.fields['sub_locality'] = _subLocalityController.text.trim();
      request.fields['district'] = _districtController.text.trim();

      if (_mediaFile != null) {
        request.files.add(
            await http.MultipartFile.fromPath('media_file', _mediaFile!.path));
      }

      var response = await request.send();

      if (response.statusCode == 200) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text("Complaint submitted successfully ✅")),
        );

        // Wait 2 seconds so user sees the message
        await Future.delayed(const Duration(seconds: 2));

        // Navigate back
        if (mounted) Navigator.of(context).pop();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text("Failed to submit complaint")),
        );
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text("Server error, try again later")),
      );
    }

    setState(() => _isSubmitting = false);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text("Raise Complaint"),
        backgroundColor: Colors.blue.shade400,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Issue type
              DropdownButtonFormField<String>(
                decoration: InputDecoration(
                  labelText: "Issue Type",
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12)),
                  filled: true,
                  fillColor: Colors.blue.shade50.withOpacity(0.7),
                ),
                value: _issueType,
                items: [
                  "Pump Malfunction",
                  "Valve Damaged",
                  "Tank Damaged",
                  "High TDS"
                ]
                    .map((issue) => DropdownMenuItem(
                  value: issue,
                  child: Text(issue),
                ))
                    .toList(),
                onChanged: (val) => setState(() => _issueType = val),
                validator: (val) =>
                val == null ? "Please select an issue type" : null,
              ),
              const SizedBox(height: 15),

              // Media upload
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text("Upload Photo/Video:",
                      style: TextStyle(fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  _mediaFile != null
                      ? (_mediaFile!.path.endsWith(".mp4")
                      ? Text(
                      "Video selected: ${_mediaFile!.path.split('/').last}")
                      : Image.file(_mediaFile!, height: 180, fit: BoxFit.cover))
                      : OutlinedButton.icon(
                    onPressed: () => _pickMedia(isVideo: false),
                    icon: const Icon(Icons.camera_alt),
                    label: const Text("Upload Photo"),
                  ),
                  const SizedBox(height: 15),
                ],
              ),

              // Auto/Manual Location
              Row(
                children: [
                  Expanded(
                    child: TextFormField(
                      controller: _streetController,
                      decoration: InputDecoration(
                        labelText: "Street / Throughfare",
                        border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12)),
                        filled: true,
                        fillColor: Colors.blue.shade50.withOpacity(0.7),
                      ),
                      validator: (val) =>
                      val!.isEmpty ? "Enter street" : null,
                    ),
                  ),
                  IconButton(
                    onPressed: _getCurrentLocation,
                    icon: const Icon(Icons.my_location, color: Colors.blue),
                  )
                ],
              ),
              const SizedBox(height: 10),

              TextFormField(
                controller: _subLocalityController,
                decoration: InputDecoration(
                  labelText: "Sub-locality",
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12)),
                  filled: true,
                  fillColor: Colors.blue.shade50.withOpacity(0.7),
                ),
                validator: (val) =>
                val!.isEmpty ? "Enter sub-locality" : null,
              ),
              const SizedBox(height: 10),

              TextFormField(
                controller: _districtController,
                decoration: InputDecoration(
                  labelText: "District",
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12)),
                  filled: true,
                  fillColor: Colors.blue.shade50.withOpacity(0.7),
                ),
                validator: (val) => val!.isEmpty ? "Enter district" : null,
              ),
              const SizedBox(height: 15),

              TextFormField(
                controller: _descriptionController,
                maxLines: 4,
                decoration: InputDecoration(
                  labelText: "Description",
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12)),
                  filled: true,
                  fillColor: Colors.blue.shade50.withOpacity(0.7),
                ),
              ),
              const SizedBox(height: 25),

              SizedBox(
                width: double.infinity,
                height: 50,
                child: ElevatedButton.icon(
                  onPressed: _isSubmitting ? null : _submitComplaint,
                  icon: _isSubmitting
                      ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(
                        color: Colors.white, strokeWidth: 2),
                  )
                      : const Icon(Icons.send),
                  label: Text(
                    _isSubmitting ? "Submitting..." : "Submit Complaint",
                    style: const TextStyle(
                        fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.blue.shade400,
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(15)),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
