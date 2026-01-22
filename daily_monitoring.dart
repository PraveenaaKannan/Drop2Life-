import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';

class DailyChecklistScreen extends StatefulWidget {
  final String operatorName;
  final String operatorEmail;

  const DailyChecklistScreen({
    super.key,
    required this.operatorName,
    required this.operatorEmail,
  });

  @override
  State<DailyChecklistScreen> createState() => _DailyChecklistScreenState();
}

class _DailyChecklistScreenState extends State<DailyChecklistScreen> {
  final _formKey = GlobalKey<FormState>();
  final _pumpHoursController = TextEditingController();
  final _tdsController = TextEditingController();
  final _turbidityController = TextEditingController();

  String? _tankLevel;
  String? _valveStatus;
  File? _imageFile;
  bool _isSaving = false;

  final picker = ImagePicker();

  Future<void> _pickImage() async {
    final pickedFile = await picker.pickImage(source: ImageSource.camera);
    if (pickedFile != null) {
      setState(() => _imageFile = File(pickedFile.path));
    }
  }

  bool _canSubmitBefore1PM() {
    final now = DateTime.now();
    final cutoff = DateTime(now.year, now.month, now.day, 13, 0); // 1 PM
    return now.isBefore(cutoff);
  }

  void _saveReport() async {
    if (!_canSubmitBefore1PM()) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text("Report can’t be submitted after 1 PM.")),
      );
      return;
    }

    if (!_formKey.currentState!.validate()) return;

    setState(() => _isSaving = true);

    // Simulate upload or send to API later
    await Future.delayed(const Duration(seconds: 2));

    setState(() => _isSaving = false);

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text("Report saved successfully ✅")),
    );

    _formKey.currentState!.reset();
    _pumpHoursController.clear();
    _tdsController.clear();
    _turbidityController.clear();
    setState(() {
      _tankLevel = null;
      _valveStatus = null;
      _imageFile = null;
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text("Daily Pump Checklist"),
        backgroundColor: Colors.blue.shade400,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                "Operator: ${widget.operatorName}",
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
              Text(
                "Date: ${DateFormat('dd-MM-yyyy').format(DateTime.now())}",
                style: const TextStyle(fontSize: 15),
              ),
              const SizedBox(height: 25),

              // Pump Running Hours
              TextFormField(
                controller: _pumpHoursController,
                keyboardType: TextInputType.number,
                decoration: InputDecoration(
                  labelText: "Pump Running Hours (can be added later)",
                  prefixIcon: const Icon(Icons.timer),
                  filled: true,
                  fillColor: Colors.blue.shade50.withOpacity(0.7),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              const SizedBox(height: 20),

              // Tank Water Level
              DropdownButtonFormField<String>(
                decoration: InputDecoration(
                  labelText: "Tank Water Level",
                  prefixIcon: const Icon(Icons.water),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  filled: true,
                  fillColor: Colors.blue.shade50.withOpacity(0.7),
                ),
                value: _tankLevel,
                items: ["Low", "Medium", "Full"]
                    .map((level) => DropdownMenuItem(
                  value: level,
                  child: Text(level),
                ))
                    .toList(),
                validator: (val) => val == null ? "Select tank level" : null,
                onChanged: (val) => setState(() => _tankLevel = val),
              ),
              const SizedBox(height: 20),

              // Valve Status
              DropdownButtonFormField<String>(
                decoration: InputDecoration(
                  labelText: "Valve Status",
                  prefixIcon: const Icon(Icons.settings_input_component),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  filled: true,
                  fillColor: Colors.blue.shade50.withOpacity(0.7),
                ),
                value: _valveStatus,
                items: ["Open", "Closed"]
                    .map((status) => DropdownMenuItem(
                  value: status,
                  child: Text(status),
                ))
                    .toList(),
                validator: (val) => val == null ? "Select valve status" : null,
                onChanged: (val) => setState(() => _valveStatus = val),
              ),
              const SizedBox(height: 20),

              // Leakage/Damage photo
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text("Visible Leakage/Damage (upload photo):",
                      style: TextStyle(fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  _imageFile != null
                      ? Image.file(_imageFile!, height: 180, fit: BoxFit.cover)
                      : OutlinedButton.icon(
                    onPressed: _pickImage,
                    icon: const Icon(Icons.camera_alt),
                    label: const Text("Upload Photo"),
                  ),
                ],
              ),
              const SizedBox(height: 25),

              // TDS / Turbidity
              Row(
                children: [
                  Expanded(
                    child: TextFormField(
                      controller: _tdsController,
                      keyboardType: TextInputType.number,
                      decoration: InputDecoration(
                        labelText: "TDS (ppm)",
                        prefixIcon: const Icon(Icons.science),
                        filled: true,
                        fillColor: Colors.blue.shade50.withOpacity(0.7),
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      validator: (val) => val!.isEmpty ? "Enter TDS" : null,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: TextFormField(
                      controller: _turbidityController,
                      keyboardType: TextInputType.number,
                      decoration: InputDecoration(
                        labelText: "Turbidity (NTU)",
                        prefixIcon: const Icon(Icons.opacity),
                        filled: true,
                        fillColor: Colors.blue.shade50.withOpacity(0.7),
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      validator: (val) => val!.isEmpty ? "Enter Turbidity" : null,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 40),

              // Save Button
              SizedBox(
                width: double.infinity,
                height: 50,
                child: ElevatedButton.icon(
                  onPressed: _isSaving ? null : _saveReport,
                  icon: _isSaving
                      ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                  )
                      : const Icon(Icons.save),
                  label: Text(
                    _isSaving ? "Saving..." : "Save Report",
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.blue.shade400,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(15)),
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
