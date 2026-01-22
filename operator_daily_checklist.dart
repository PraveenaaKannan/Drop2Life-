import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';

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
  bool _reportAlreadySubmitted = false;

  final picker = ImagePicker();

  @override
  void initState() {
    super.initState();
    _checkExistingReport();
  }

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

  /// 🔹 Check if report already exists for today
  Future<void> _checkExistingReport() async {
    try {
      final response = await http.post(
        Uri.parse("http://10.181.60.64/drop2life/get_daily_checklist.php"),
        body: {
          'operator_email': widget.operatorEmail,
          'date': DateFormat('yyyy-MM-dd').format(DateTime.now()),
        },
      );

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['status'] == 'exists') {
          setState(() {
            _reportAlreadySubmitted = true;
            _pumpHoursController.text = data['pump_hours'] ?? '';
            _tankLevel = data['tank_level'];
            _valveStatus = data['valve_status'];
            _tdsController.text = data['tds'] ?? '';
            _turbidityController.text = data['turbidity'] ?? '';
          });
        }
      }
    } catch (e) {
      debugPrint("Error checking existing report: $e");
    }
  }

  /// 🔹 Save or update report
  Future<void> _saveReport() async {
    if (!_reportAlreadySubmitted && !_canSubmitBefore1PM()) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text("Report can’t be submitted after 1 PM.")),
      );
      return;
    }

    if (!_reportAlreadySubmitted && !_formKey.currentState!.validate()) return;

    setState(() => _isSaving = true);

    try {
      var request = http.MultipartRequest(
        'POST',
        Uri.parse('http://10.181.60.64/drop2life/save_daily_checklist.php'),
      );

      request.fields['operator_name'] = widget.operatorName;
      request.fields['operator_email'] = widget.operatorEmail;
      request.fields['pump_hours'] = _pumpHoursController.text.trim();
      request.fields['tank_level'] = _tankLevel ?? '';
      request.fields['valve_status'] = _valveStatus ?? '';
      request.fields['tds'] = _tdsController.text.trim();
      request.fields['turbidity'] = _turbidityController.text.trim();
      request.fields['date'] = DateFormat('yyyy-MM-dd').format(DateTime.now());
      request.fields['is_update'] = _reportAlreadySubmitted ? '1' : '0';

      if (_imageFile != null && !_reportAlreadySubmitted) {
        request.files.add(await http.MultipartFile.fromPath('leakage_photo', _imageFile!.path));
      }

      var response = await request.send();
      var respStr = await response.stream.bytesToString();
      debugPrint("Response: $respStr");

      if (response.statusCode == 200) {
        setState(() {
          _reportAlreadySubmitted = true;
        });

        showDialog(
          context: context,
          builder: (_) => AlertDialog(
            title: const Text("✅ Success"),
            content: Text(_reportAlreadySubmitted
                ? "Pump Running Hours updated successfully."
                : "Daily report saved successfully."),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context),
                child: const Text("OK"),
              ),
            ],
          ),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text("Failed to save report: $respStr")),
        );
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text("Server error: $e")),
      );
    }

    setState(() => _isSaving = false);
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

              TextFormField(
                controller: _pumpHoursController,
                keyboardType: TextInputType.number,
                decoration: InputDecoration(
                  labelText: "Pump Running Hours",
                  prefixIcon: const Icon(Icons.timer),
                  filled: true,
                  fillColor: Colors.blue.shade50.withOpacity(0.7),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              const SizedBox(height: 20),

              if (!_reportAlreadySubmitted) ...[
                DropdownButtonFormField<String>(
                  decoration: InputDecoration(
                    labelText: "Tank Water Level",
                    prefixIcon: const Icon(Icons.water_drop),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    filled: true,
                    fillColor: Colors.blue.shade50.withOpacity(0.7),
                  ),
                  value: _tankLevel,
                  hint: const Text("Select Tank Level"),
                  items: ["Low", "Medium", "Full"]
                      .map((level) => DropdownMenuItem(value: level, child: Text(level)))
                      .toList(),
                  validator: (val) => val == null ? "Select tank level" : null,
                  onChanged: (val) => setState(() => _tankLevel = val),
                ),
                const SizedBox(height: 20),

                DropdownButtonFormField<String>(
                  decoration: InputDecoration(
                    labelText: "Valve Status",
                    prefixIcon: const Icon(Icons.build),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    filled: true,
                    fillColor: Colors.blue.shade50.withOpacity(0.7),
                  ),
                  value: _valveStatus,
                  hint: const Text("Select Valve Status"),
                  items: ["Good", "Damaged"]
                      .map((status) => DropdownMenuItem(value: status, child: Text(status)))
                      .toList(),
                  validator: (val) => val == null ? "Select valve status" : null,
                  onChanged: (val) => setState(() => _valveStatus = val),
                ),
                const SizedBox(height: 20),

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
              ],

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
                    _isSaving
                        ? "Saving..."
                        : _reportAlreadySubmitted
                        ? "Update Pump Hours"
                        : "Save Report",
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
