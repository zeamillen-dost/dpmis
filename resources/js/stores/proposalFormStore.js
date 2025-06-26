import { defineStore } from 'pinia'
import axios from 'axios';

export const useProposalFormStore = defineStore('proposalForm', {
  state: () => ({
    submissionId: null,
    currentStep: 0,
    formData: {
      step1: {
        concept_proposal: '',
        call_for_proposal: '',
        proposal_type: '',
        proposal_classification: ''
      },
      step2b: {
        // For submission Data
        revision_id: 0,
        proposal_code:"",
        public_title:"",
        scientific_title:"",
        description:"",
        implementing_agency_id:0,
        co_implementing_agency_ids:{},
        cooperating_agencies:{},
        research_type:0,
        hnrda_id:0,
        hnrda_item_id:0,
        sdg_ids:{},
        pillars_id:0,
        pareas_id:0,
        socioE_ids:{},
        portfolio_ids:{},
        executive_summary:"",
        introduction:"",
        rationale:"",
        scientific_framework:"",
        objectives:"",
        specific_objectives:"",
        literature:"",
        methodology:"",
        six_p_publication:{},
        six_p_patent:{},
        six_p_product:{},
        six_p_people:{},
        six_p_place:{},
        six_p_policy:{},
        expected_outcome:"",
        social_impact:"",
        economic_impact:"",
        beneficiaries:"",
        sustainability:"",
        gad_score:0,
        limitations:"",
        risks_assumptions:"",
        literature_cited:"",
        project_management:"",
        startup_background:"",
        duration:0,
        target_start_date:"",
        target_completion_date:"",
        multi_year:0,
        project_year:0,
        program:0,
        first_project_id:0,
        monitoring_agency_ids:"",
        evaluating_agency_ids:"",
        proponent_agency_ids:"",
        other_implementing_agency:0,
        cl_ids:"",
        region_id:0,
        province_id:0,
        municipality_id:0,
        barangay_id:0,
        nationwide:"",
        region_ids:"",
        province_ids:"",
        municipality_ids:"",
        multi_country:0,
        countries:"",
        discussion:"",
        nonrd_id:0,
        researcher_id:0,
        marketing_commercial_viability:"",
        proposed_measure:"",
        results_rd_conducted:"",
        prexc_id:0,
        dost_outcome_id:0,
        pdp_id:0,
        pdp_item_id:0,
        function_id:0,

        // For 6Ps
        pub_isoscopus:"",
        pub_highimpact:"",
        pub_industry:"",
        pat_volume:"",
        pat_success:"",
        pat_globalPat:"",
        pat_um:"",
        pat_citations:"",
        pat_percentCited:"",
        pat_umFiled:"",
        pat_umGranted:"",
        pat_ipFiled:"",
        pat_granted:"",
        prod_rdIdeation:"",
        prod_techReadiness:"",
        prod_trl1:"",
        prod_trl2:"",
        prod_trl3:"",
        prod_trl4:"",
        prod_trl5:"",
        prod_trl6:"",
        prod_trl7:"",
        prod_trl8:"",
        prod_trl9:"",
        prod_investment:"",
        prod_rdTechtransfer:"",
        prod_rdExtension:"",
        prod_integrated:"",
        prod_canvasDev:"",
        prod_rdCommercialized:"",
        ppl_gradStudies:"",
        ppl_profDev:"",
        ppl_policies:"",
        ppl_stMsmes:"",
        ppl_stiJobs:"",
        ppl_stStartups:"",
        ppl_extension:"",
        pp_projects:"",
        pp_incubatees:"",
        pp_investment:"",
        pp_pesoValue:"",
        pp_privateS:"",
        pp_industryCollab:"",
        pp_commCollab:"",
        pp_grants:"",
        pp_umCommercialized:"",
        pol_policies:"",
      },
      step3: {},
      step4: {},
      step5: {}
    }
  }),
  actions: {
    goToStep(step) {
      this.currentStep = step
    },
    updateStep(key, data) {
      this.formData[key] = { ...this.formData[key], ...data }
    },
    async saveStep(step) {
      if (!this.submissionId) {
        throw new Error('Submission ID not set')
      }

      const payload = {
        step,
        ...this.formData[`step${step}`],
      }

      try {
        const res = await axios.patch(`/submissions/${this.submissionId}`, payload)
        console.log(`Step ${step} saved`, res.data)
      } catch (err) {
        console.error(`Error saving step ${step}`, err.response?.data || err.message)
        throw err
      }
    },
    async createSubmission() {
      const payload = this.formData.step1

      try {
        const res = await axios.post('/submissions', payload)
        this.submissionId = res.data.submission_id
        console.log('Created submission with ID', this.submissionId)
      } catch (err) {
        console.error('Error creating submission', err.response?.data || err.message)
        throw err
      }
    }
  }
})
