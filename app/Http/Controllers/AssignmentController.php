<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\Asset;
use App\Models\Assignment;
use App\Models\RepairHistory;
use App\Models\Department;
use App\Models\PreparedBy;
use PhpOffice\PhpWord\TemplateProcessor;
use App\Support\ActivityLogContext;

class AssignmentController extends Controller
{
    public function assign()
    {

        $assets = Asset::where('status', 'Available')->get();
        $departments = Department::where('is_active', true)->get();
        $preparedby_options = PreparedBy::where('is_active', true)->get();
        $data = array_merge(compact('assets', 'departments', 'preparedby_options'));
        return view('inventories.assign', compact('data'));
    }
    public function assign_user(Request $request, ActivityLogContext $activityContext)
    {
        $activityContext->start();

        try {

            DB::transaction(function () use ($request) {
                $assignment = Assignment::create([
                    'asset_id' => $request->asset_id,
                    'user_name' => $request->user_name,
                    'department_id' => $request->department,
                    'location' => $request->location,
                    'designation' => $request->designation,
                    'inclusion' => $request->inclusion,
                    'preparedby_id' => $request->prepared_by,
                    'release_date' => now(),
                    'phone_number' => $request->phone_number,
                ]);
                // dd($assignment);

                $target_asset = Asset::where('id', $request->asset_id)->first();
                $target_asset->status = 'Assigned';
                $target_asset->save();
            });
        } finally {
            $activityContext->end();
        }
        return redirect(route('inventory.display_index'))->with('success-assignment', 'User Successfully assigned')->withFragment('assignment');
    }

    public function edit_assignment(Assignment $assignment)
    {
        $department = Department::where('is_active', true)->get();
        $preparedby_options = PreparedBy::where('is_active', true)->get();
        $data = array_merge(compact('department', 'preparedby_options', 'assignment'));
        return view('inventories.edit_assignment', compact('data'));
    }
    public function update_assignment(Assignment $assignment, Request $request)
    {
        // dd($request->all());
        $assignment->fill($request->input('assignment'));
        if (!$assignment->isDirty()) {
            return back()->with('info', 'No change made');
        }
        $filters = $request->input('filters', []);
        $assignment->save();
        return redirect(route('inventory.display_index', $filters))->with('success-assignment', 'Successfully Updated')->withFragment('assignment');
    }
    public function delete_assignment(Assignment $assignment)
    {
        $department = Department::find($assignment->department_id);
        return view('inventories.delete_assignment', compact('assignment', 'department'));
    }
    public function remove_assignment(Assignment $assignment, Request $request, ActivityLogContext $activityContext)
    {
        $activityContext->start();

        try {

            DB::transaction(function () use ($assignment) {

                $target_asset = Asset::find($assignment->asset_id);
                $target_asset->status = 'Available';
                $target_asset->save();

                $assignment->delete();
            });
            $filters = $request->input('filters', []);
        } finally {
            $activityContext->end();
        }

        return redirect(route('inventory.display_index', $filters))->with('success-assignment', 'Successfully Deleted')->withFragment('assignment');
    }

    public function returnpage_assignment(Assignment $assignment)
    {
        return view('inventories.return', ['assignment' => $assignment]);
    }
    public function confirm_return(Assignment $assignment, Request $request, ActivityLogContext $activityContext)
    {

        $assignment->fill($request->input('return'));
        $target_asset = Asset::find($assignment->asset_id);
        $return_status = $assignment->status;
        // $target_assignment = Assignment::find($assignment->id);

        $activityContext->start();

            try {

        DB::transaction(function () use ($assignment, $request, $target_asset, $return_status) {

            if ($assignment->status === "For Repair") {
                $repairhistory = RepairHistory::create([
                    'asset_id' => $target_asset->id,
                    'assignment_id' => $assignment->id,
                    'user_name' => $assignment->user_name,
                    'asset_tag' => $target_asset->asset_tag,
                    'type' => $request->input('return.status'),
                    'repair_status' => 'In progress',
                    'description' => $request->input('return.remarks'),
                    'previous_remarks' => $request->input('return.remarks')
                ]);
            }

            if ($assignment->status == "Spare") {
                $target_asset->status = 'Available';
                $assignment->status = 'Returned';
            } else {
                $target_asset->status = $return_status;
                $assignment->status = $return_status;
            }
            $target_asset->save();
            $assignment->save();
        });

        $filters = $request->input('filters', []);

        } finally {
            $activityContext->end();
        }

        return redirect(route('inventory.display_index', $filters))->with('success-assignment', 'Successfully Updated')->withFragment('assignment');
    }
    public function undo_return(Assignment $assignment, ActivityLogContext $activityContext)
    {

        $repair_id = RepairHistory::where('asset_id', $assignment->asset_id)
            ->where('assignment_id', $assignment->id)
            ->latest('created_at')
            ->first();
        // dd($repair_id);

        $activityContext->start();

            try {

        DB::transaction(function () use ($assignment, $repair_id) {
            if ($repair_id) {
                if ($repair_id->repair_status_after === "repaired") {
                    $assignment->update([
                        'status' => $repair_id->type,
                        'remarks' => $repair_id->previous_remarks
                    ]);
                    $assignment->asset->update([
                        'status' => $repair_id->type
                    ]);
                    $repair_id->update([
                        'repair_status' => 'In progress',
                        'return_outcome' => '',
                        'repair_status_after' => ''
                    ]);
                } else {
                    $assignment->update([
                        'status' => 'In Use',
                        'remarks' => '',
                    ]);

                    $assignment->asset->update([
                        'status' => 'Assigned',
                    ]);
                    $repair_id->update([
                        'repair_status' => 'Cancelled',
                        'description' => $repair_id->description . ' | Undo Repair'
                    ]);
                }
            } else {
                $assignment->update([
                    'status' => 'In Use',
                    'remarks' => '',
                ]);

                $assignment->asset->update([
                    'status' => 'Assigned',
                ]);
            }
        });

        } finally {
            $activityContext->end();
        }

        return back()->with('success-assignment', 'Action has been undone.')->withFragment('assignment');
    }

    public function mark_as_complete(Request $request, $id, ActivityLogContext $activityContext)
    {
        $assignment = Assignment::findOrFail($id);
        $option = $request->assignment_option;

        $repair_id = RepairHistory::where('asset_id', $assignment->asset_id)
            ->latest('created_at')
            ->first();

        $activityContext->start();

            try {

        DB::transaction(function () use ($repair_id, $option, $assignment) {
            if ($repair_id) {
                $repair_id->update([
                    'repair_status' => 'Completed',
                    'return_outcome' => $option,
                    'repair_status_after' => 'repaired'
                    // 'previous_assignment_status' => $assignment->status,
                    // 'previous_asset_status' => $assignment->asset->status
                ]);
            }

            if ($option === "keep") {
                $assignment->update([
                    'status' => 'In Use',
                    'remarks' => ''
                ]);
                $assignment->asset->update([
                    'status' => 'Assigned'
                ]);
            }
            if ($option === "spare") {
                $assignment->update([
                    'status' => 'Returned',
                    'remarks' => ''
                ]);
                $assignment->asset->update([
                    'status' => 'Available'
                ]);
            }
        });
        } finally {
            $activityContext->end();
        }

        return back()->with('success-assignment', 'Successfully Mark as Complete')->withFragment('assignment');
    }

    public function print_liabilityform(Assignment $assignment)
    {
        $assignment->load(['asset.hardware', 'asset.software']);

        $asset = $assignment->asset;

        $assignment_count = Assignment::where('asset_id', $asset->id)->count();
        $remarks = $assignment_count === 1 ? 'Brand New' : 'Reissued';
        $prepared_by = PreparedBy::find($assignment->preparedby_id);
        $department = Department::find($assignment->department_id);
        // dd($department);

        $template = new TemplateProcessor(
            storage_path('app/templates/liability_form.docx')
        );

        $label = "SERIAL NO.";
        $serial = $asset->serial_number;
        if ($asset->device_type->identifier) {
            $label = "PRODUCT KEY";
            $serial = $asset->software->product_key_os;
        }
        if ($asset->device_type->code == 'cp') {
            $label = "IMEI";
        }
        $combined_description = $asset->item_description;
        if ($assignment->inclusion) {
            $combined_description .= ', ' . $assignment->inclusion;
        }

        $template->setValue('label', $label);
        $template->setValue('item_description', $combined_description);
        $template->setValue('user_name', htmlspecialchars($assignment->user_name ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8'));
        $template->setValue('department', htmlspecialchars($department->name ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8'));
        $template->setValue('designation', htmlspecialchars($assignment->designation ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8'));
        $template->setValue('remarks', htmlspecialchars($remarks ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8'));
        $template->setValue('it_name', htmlspecialchars($prepared_by->name ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8'));
        $template->setValue('serial_number', htmlspecialchars($serial ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8'));
        $template->setValue('created_at', $assignment->created_at->format('m/d/Y'));

        $fileName = 'Liability_Form_' .
            $asset->asset_tag . '_' .
            preg_replace(
                '/[\/\\\\:*?"<>|]/',
                '_',
                preg_replace('/\s+/', '_', trim($assignment->user_name))
            ) . '_' .
            $assignment->id .
            '.docx';

        $outputPath = storage_path('app/' . $fileName);

        $template->saveAs($outputPath);

        return response()
            ->download($outputPath, $fileName)
            ->deleteFileAfterSend(true);
    }
}
